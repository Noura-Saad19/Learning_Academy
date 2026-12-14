'use strict';

const L = require('../lib');

/** An admin answers the request, writes a coupon, and reads the money pages. */
module.exports = async function admin() {
  const { studentEmail } = L.readState();
  const browser = await L.launch();
  const page = await browser.newPage();
  page.on('dialog', (dialog) => dialog.accept());

  try {
    await L.signIn(page, 'admin', 'admin@learningacademy.test', 'password');
    await L.expectSees(page, 'Welcome back', 'the dashboard');

    // approve the browser student's request on the trainer's course
    await L.open(page, '/dashboard/requests?status=pending&course=19');
    await L.expectSees(page, studentEmail, 'the requests queue for the trainer course');

    const approveAction = await page.evaluate((email) => {
      const rows = [...document.querySelectorAll('tbody tr')];
      const row = rows.find((tr) => tr.innerText.includes(email));
      if (!row) return null;
      const form = row.querySelector('form[action*="/approve"]');
      return form ? form.getAttribute('action') : null;
    }, studentEmail);

    if (!approveAction) {
      throw new Error('No approve form in the row for ' + studentEmail);
    }

    await L.submit(page, 'form[action="' + approveAction + '"]');
    await L.expectSees(page, 'Request approved', 'the requests queue after approving');

    // a coupon, written the way an admin writes one
    // a code unique to this run, because a code is stored once and a second
    // run must not depend on what an earlier one wrote
    const code = 'BROWSER' + String(Date.now()).slice(-6);
    await L.open(page, '/dashboard/coupons/create');
    await L.fill(page, 'input[name=code]', code);
    await page.select('select[name=type]', 'percent');
    await L.fill(page, 'input[name=value]', '10');
    await page.select('select[name=course_id]', '1');
    await L.submit(page, 'form[action$="/dashboard/coupons"]');
    await L.expectSees(page, code, 'the coupon list');

    // the money and history pages answer with their own headings
    await L.open(page, '/dashboard/revenue');
    await L.expectSees(page, 'Collected', 'the revenue report');
    await L.open(page, '/dashboard/kpis');
    await L.expectSees(page, 'Key numbers', 'the key numbers page');
    await L.open(page, '/dashboard/activity');
    await L.expectSees(page, 'Activity log', 'the activity log');
    await L.expectSees(page, 'Approved a request', 'the activity log after an approval');
    await L.open(page, '/dashboard/settings/academy');
    await L.expectSees(page, 'Academy settings', 'the settings page');
  } finally {
    await browser.close();
  }
};
