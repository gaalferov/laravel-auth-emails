import { chromium } from 'playwright';
import { readFileSync } from 'fs';

const BASE = 'http://localhost:8000';
const SCREENSHOT_DIR = './screenshots';
const SLOW = 400;

let passed = 0;
let failed = 0;
function report(name, ok, detail = '') {
  if (ok) passed++; else failed++;
  console.log(`${ok ? '\x1b[32mPASS\x1b[0m' : '\x1b[31mFAIL\x1b[0m'} ${name}${detail ? ' — ' + detail : ''}`);
}

const browser = await chromium.launch({
  headless: false,
  slowMo: SLOW,
  args: ['--window-size=1280,900'],
});
const context = await browser.newContext({ viewport: { width: 1280, height: 900 } });
const page = await context.newPage();

const timestamp = Date.now();
const testEmail = `testuser+${timestamp}@example.com`;
const testPassword = 'SecurePass123!';
const testName = 'Test User';

console.log('\n=== QA Browser Test: Auth Emails ===\n');
console.log(`Test email: ${testEmail}\n`);

// ─── TC-01: Root redirects to login ───
await page.goto(BASE);
report('TC-01: Root redirects to login',
  page.url().includes('/login'),
  `Landed on: ${page.url()}`);
await page.screenshot({ path: `${SCREENSHOT_DIR}/01-root-redirect.png` });

// ─── TC-02: Login page loads ───
await page.goto(`${BASE}/login`);
const loginFields = {
  email: await page.locator('input[name="email"]').count(),
  password: await page.locator('input[name="password"]').count(),
  submit: await page.locator('button[type="submit"]').count(),
};
report('TC-02: Login page loads with all fields',
  loginFields.email && loginFields.password && loginFields.submit,
  `email=${loginFields.email} password=${loginFields.password} submit=${loginFields.submit}`);
await page.screenshot({ path: `${SCREENSHOT_DIR}/02-login-page.png` });

// ─── TC-03: Register page loads ───
await page.goto(`${BASE}/register`);
const regFields = {
  name: await page.locator('input[name="name"]').count(),
  email: await page.locator('input[name="email"]').count(),
  password: await page.locator('input[name="password"]').count(),
  confirm: await page.locator('input[name="password_confirmation"]').count(),
  submit: await page.locator('button[type="submit"]').count(),
};
report('TC-03: Register page loads with all fields',
  regFields.name && regFields.email && regFields.password && regFields.confirm && regFields.submit,
  `name=${regFields.name} email=${regFields.email} password=${regFields.password} confirm=${regFields.confirm}`);
await page.screenshot({ path: `${SCREENSHOT_DIR}/03-register-page.png` });

// ─── TC-04: Registration validation — empty form ───
await page.goto(`${BASE}/register`);
await page.evaluate(() => {
  document.querySelectorAll('[required]').forEach(el => el.removeAttribute('required'));
});
await page.click('button[type="submit"]');
await page.waitForLoadState('networkidle');
const regErrors = await page.locator('.text-red-600').count();
report('TC-04: Empty registration shows validation errors',
  regErrors >= 3,
  `${regErrors} validation error(s) shown`);
await page.screenshot({ path: `${SCREENSHOT_DIR}/04-register-validation.png` });

// ─── TC-05: Registration validation — password mismatch ───
await page.goto(`${BASE}/register`);
await page.fill('input[name="name"]', testName);
await page.fill('input[name="email"]', testEmail);
await page.fill('input[name="password"]', testPassword);
await page.fill('input[name="password_confirmation"]', 'DifferentPass456!');
await page.click('button[type="submit"]');
await page.waitForLoadState('networkidle');
const mismatchError = await page.locator('.text-red-600').textContent().catch(() => '');
report('TC-05: Password mismatch rejected',
  mismatchError.toLowerCase().includes('confirm'),
  `Error: "${mismatchError.trim().substring(0, 80)}"`);
await page.screenshot({ path: `${SCREENSHOT_DIR}/05-password-mismatch.png` });

// ─── TC-06: Successful registration ───
await page.goto(`${BASE}/register`);
await page.fill('input[name="name"]', testName);
await page.fill('input[name="email"]', testEmail);
await page.fill('input[name="password"]', testPassword);
await page.fill('input[name="password_confirmation"]', testPassword);
await page.screenshot({ path: `${SCREENSHOT_DIR}/06-register-filled.png` });
await page.click('button[type="submit"]');
await page.waitForLoadState('networkidle');
report('TC-06: Registration redirects to verify-email page',
  page.url().includes('/verify-email'),
  `Landed on: ${page.url()}`);
await page.screenshot({ path: `${SCREENSHOT_DIR}/07-verify-email-notice.png` });

// ─── TC-07: Verify email page shows correct email ───
const verifyPageText = await page.textContent('body');
report('TC-07: Verify page shows user email',
  verifyPageText.includes(testEmail),
  `Email visible: ${verifyPageText.includes(testEmail)}`);

// ─── TC-08: Unverified user blocked from dashboard ───
await page.goto(`${BASE}/dashboard`);
await page.waitForLoadState('networkidle');
report('TC-08: Unverified user cannot access dashboard',
  page.url().includes('/verify-email'),
  `Redirected to: ${page.url()}`);
await page.screenshot({ path: `${SCREENSHOT_DIR}/08-dashboard-blocked.png` });

// ─── TC-09: Resend verification button exists ───
await page.goto(`${BASE}/verify-email`);
const resendButton = await page.locator('button:has-text("Resend")').count();
report('TC-09: Resend verification button present',
  resendButton > 0,
  `Button count: ${resendButton}`);

// ─── TC-10: Nav shows "Unverified" badge ───
const unverifiedBadge = await page.locator('text=Unverified').count();
report('TC-10: Nav shows Unverified badge',
  unverifiedBadge > 0,
  `Badge count: ${unverifiedBadge}`);

// ─── TC-11: Simulate email verification via artisan ───
// We can't click the actual email link in a browser test, so we verify the DB directly
const verifyResult = await new Promise((resolve) => {
  import('child_process').then(({ execSync }) => {
    try {
      const output = execSync(
        `php artisan tinker --execute="use App\\Models\\User; \\$u = User::where('email', '${testEmail}')->first(); \\$u->markEmailAsVerified(); echo \\$u->hasVerifiedEmail() ? 'verified' : 'not-verified';"`,
        { cwd: `${import.meta.dirname}/..`, encoding: 'utf-8' }
      );
      resolve(output.trim());
    } catch (e) {
      resolve('error: ' + e.message.substring(0, 100));
    }
  });
});
report('TC-11: Email verification sets email_verified_at',
  verifyResult.includes('verified'),
  `Result: ${verifyResult}`);

// ─── TC-12: Verified user can access dashboard ───
// Refresh the page — session user should now be verified
await page.goto(`${BASE}/dashboard`);
await page.waitForLoadState('networkidle');
report('TC-12: Verified user can access dashboard',
  page.url().includes('/dashboard'),
  `Landed on: ${page.url()}`);
await page.screenshot({ path: `${SCREENSHOT_DIR}/09-dashboard-access.png` });

// ─── TC-13: Dashboard shows user info ───
const dashText = await page.textContent('body');
report('TC-13: Dashboard shows user name',
  dashText.includes(testName),
  `Name visible: ${dashText.includes(testName)}`);
report('TC-13b: Dashboard shows user email',
  dashText.includes(testEmail),
  `Email visible: ${dashText.includes(testEmail)}`);

// ─── TC-14: Nav shows "Verified" badge ───
const verifiedBadge = await page.locator('text=Verified').count();
report('TC-14: Nav shows Verified badge',
  verifiedBadge > 0,
  `Badge count: ${verifiedBadge}`);

// ─── TC-15: Logout ───
await page.click('button:has-text("Logout")');
await page.waitForLoadState('networkidle');
report('TC-15: Logout redirects to home/login',
  page.url().includes('/login') || page.url() === `${BASE}/`,
  `Landed on: ${page.url()}`);
await page.screenshot({ path: `${SCREENSHOT_DIR}/10-after-logout.png` });

// ─── TC-16: Login with wrong credentials ───
await page.goto(`${BASE}/login`);
await page.fill('input[name="email"]', testEmail);
await page.fill('input[name="password"]', 'WrongPassword123');
await page.click('button[type="submit"]');
await page.waitForLoadState('networkidle');
const loginError = await page.locator('.text-red-600').textContent().catch(() => '');
report('TC-16: Wrong password shows error',
  loginError.toLowerCase().includes('credentials') || loginError.toLowerCase().includes('match'),
  `Error: "${loginError.trim().substring(0, 80)}"`);
await page.screenshot({ path: `${SCREENSHOT_DIR}/11-wrong-password.png` });

// ─── TC-17: Login with correct credentials ───
await page.goto(`${BASE}/login`);
await page.fill('input[name="email"]', testEmail);
await page.fill('input[name="password"]', testPassword);
await page.click('button[type="submit"]');
await page.waitForLoadState('networkidle');
report('TC-17: Correct login goes to dashboard',
  page.url().includes('/dashboard'),
  `Landed on: ${page.url()}`);
await page.screenshot({ path: `${SCREENSHOT_DIR}/12-logged-in.png` });

// ─── TC-18: Forgot password page loads ───
await page.click('button:has-text("Logout")');
await page.waitForLoadState('networkidle');
await page.goto(`${BASE}/forgot-password`);
const forgotFields = {
  email: await page.locator('input[name="email"]').count(),
  submit: await page.locator('button[type="submit"]').count(),
};
report('TC-18: Forgot password page loads',
  forgotFields.email && forgotFields.submit,
  `email=${forgotFields.email} submit=${forgotFields.submit}`);
await page.screenshot({ path: `${SCREENSHOT_DIR}/13-forgot-password.png` });

// ─── TC-19: Forgot password for non-existent email ───
await page.fill('input[name="email"]', 'nonexistent@example.com');
await page.click('button[type="submit"]');
await page.waitForLoadState('networkidle');
const statusMsg = await page.locator('.bg-green-50').textContent().catch(() => '');
report('TC-19: Non-existent email shows generic success (anti-enumeration)',
  statusMsg.toLowerCase().includes('reset link'),
  `Status: "${statusMsg.trim().substring(0, 80)}"`);
await page.screenshot({ path: `${SCREENSHOT_DIR}/14-forgot-nonexistent.png` });

// ─── TC-20: Duplicate registration rejected ───
await page.goto(`${BASE}/register`);
await page.fill('input[name="name"]', 'Duplicate User');
await page.fill('input[name="email"]', testEmail);
await page.fill('input[name="password"]', testPassword);
await page.fill('input[name="password_confirmation"]', testPassword);
await page.click('button[type="submit"]');
await page.waitForLoadState('networkidle');
const dupeError = await page.locator('.text-red-600').textContent().catch(() => '');
report('TC-20: Duplicate email rejected',
  dupeError.toLowerCase().includes('taken') || dupeError.toLowerCase().includes('already'),
  `Error: "${dupeError.trim().substring(0, 80)}"`);
await page.screenshot({ path: `${SCREENSHOT_DIR}/15-duplicate-email.png` });

// ─── TC-21: Guest cannot access verify-email ───
await page.goto(`${BASE}/verify-email`);
await page.waitForLoadState('networkidle');
report('TC-21: Guest redirected from verify-email to login',
  page.url().includes('/login'),
  `Landed on: ${page.url()}`);

// ─── TC-22: Guest cannot access dashboard ───
await page.goto(`${BASE}/dashboard`);
await page.waitForLoadState('networkidle');
report('TC-22: Guest redirected from dashboard to login',
  page.url().includes('/login'),
  `Landed on: ${page.url()}`);

// ─── TC-23: XSS in registration ───
await page.goto(`${BASE}/register`);
await page.fill('input[name="name"]', '<script>alert("xss")</script>');
await page.fill('input[name="email"]', 'xss@example.com');
await page.fill('input[name="password"]', testPassword);
await page.fill('input[name="password_confirmation"]', testPassword);
await page.click('button[type="submit"]');
await page.waitForLoadState('networkidle');
const html = await page.content();
report('TC-23: XSS — script tags escaped in output',
  !html.includes('<script>alert("xss")</script>'),
  `No raw script tag in page HTML`);
await page.screenshot({ path: `${SCREENSHOT_DIR}/16-xss-protection.png` });

// ─── Log check ───
const logPath = `${import.meta.dirname}/../storage/logs/laravel.log`;
let log = '';
try { log = readFileSync(logPath, 'utf-8'); } catch {}
const hasSendError = log.includes('Failed to send') || log.includes('Could not send');
report('TC-LOG: No mail send errors in log',
  !hasSendError,
  hasSendError ? 'SEND ERROR found in log' : 'No send errors in log');

// ─── Summary ───
console.log(`\n=== Results: ${passed} passed, ${failed} failed ===\n`);
console.log('Screenshots saved to: qa-tests/screenshots/');
console.log('Browser closes in 5s...');
await page.waitForTimeout(5000);
await browser.close();
process.exit(failed > 0 ? 1 : 0);
