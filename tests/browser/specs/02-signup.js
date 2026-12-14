'use strict';

const fs = require('fs');
const path = require('path');
const L = require('../lib');

/**
 * A new student signs up, confirms the address from the emailed link, and lands
 * on an empty enrolments page that explains itself.
 */
module.exports = async function signup() {
  const email = 'browser.' + Date.now() + '@example.test';
  const password = 'Browser-Passw0rd!';
  const browser = await L.launch();
  const page = await browser.newPage();

  try {
    // only the mail this spec causes matters; the log holds older runs too
    const logPath = path.join(__dirname, '../../../storage/logs/laravel.log');
    const logBefore = fs.existsSync(logPath) ? fs.statSync(logPath).size : 0;

    await L.open(page, '/student/register');
    await L.fill(page, 'input[name=name]', 'Browser Student');
    await L.fill(page, 'input[name=email]', email);
    await L.fill(page, 'input[name=phone]', '01012345678');
    await L.fill(page, 'input[name=password]', password);
    await L.fill(page, 'input[name=password_confirmation]', password);
    await L.submit(page, 'form[action$="/student/register"]');

    if (!page.url().endsWith('/student/email/verify')) {
      throw new Error('After registering the student should be asked to verify, landed on ' + page.url());
    }
    await L.expectSees(page, 'Check your inbox', 'the verification notice');

    // the link the academy emailed; MAIL_MAILER=log writes it to the log file
    const log = fs.readFileSync(logPath, 'utf8').slice(logBefore);
    const links = [...log.matchAll(/http:\/\/[^\s"'<>]*\/student\/email\/verify\/\d+\/[^\s"'<>]+/g)].map((m) => m[0].replace(/&amp;/g, '&'));
    const link = links[links.length - 1];

    if (!link) {
      throw new Error('No verification link was written to the log after registering');
    }

    // The verification route is throttled per connection (six a minute). A suite
    // run straight after another one, or a household behind one address, can
    // reach that ceiling, so the spec waits it out rather than reporting a
    // product failure that is really a rate limit doing its job.
    let verified = false;
    for (let attempt = 0; attempt < 3 && !verified; attempt += 1) {
      await L.open(page, link.replace(/^https?:\/\/[^/]+/, ''));
      const body = await L.text(page);
      if (body.includes('Too many requests')) {
        await new Promise((resolve) => setTimeout(resolve, 21000));
        continue;
      }
      verified = body.includes('No requests yet');
      if (!verified) {
        throw new Error('The verification link did not sign the student in: ' + page.url() + '\nThe page said: ' + body.slice(0, 300));
      }
    }

    if (!verified) {
      throw new Error('The verification link stayed throttled after three attempts');
    }

    L.writeState({ studentEmail: email, studentPassword: password });
  } finally {
    await browser.close();
  }
};
