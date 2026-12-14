'use strict';

const L = require('../lib');

/**
 * The student asks for a place, walks to the pay page from their own enrolments,
 * is refused a code that is not theirs, pays through the test button, and the
 * request reads Paid. They also ask for a place on the trainer's course, which
 * the admin answers in a later spec.
 */
module.exports = async function pay() {
  const { studentEmail, studentPassword } = L.readState();
  const browser = await L.launch();
  const page = await browser.newPage();

  try {
    await L.signIn(page, 'student', studentEmail, studentPassword);

    // a place on a paid course
    await L.open(page, '/category/1/course/1');
    await L.submit(page, 'form[action$="/student/enrollments/1/request"]');
    await L.expectSees(page, 'is in', 'the course page after asking for a place');

    // and a place on the trainer's own course, for the lesson and certificate specs
    await L.open(page, '/category/1/course/19');
    await L.submit(page, 'form[action$="/student/enrollments/19/request"]');
    await L.expectSees(page, 'is in', 'the course page after asking for a place');

    // the pay page the student is sent to
    await L.open(page, '/student/enrollments');
    const payHref = await page.evaluate(() => {
      const link = [...document.querySelectorAll('a')].find((a) => /\/pay\/\d+\?/.test(a.getAttribute('href') || ''));
      return link ? link.getAttribute('href') : null;
    });

    if (!payHref) {
      throw new Error('The enrolments page offered no pay link for an unpaid request');
    }

    await L.open(page, payHref);
    const payPage = await L.text(page);
    if (!/Amount due/.test(payPage) || !/[0-9][0-9,]*\.00 EGP/.test(payPage)) {
      throw new Error('The pay page did not state the amount due: ' + page.url());
    }
    await L.expectSees(page, 'Simulate a successful payment', 'the pay page in test mode');

    // a code that does not exist is refused with a sentence
    await L.fill(page, 'form[action*="/coupon?"] input[name=code]', 'NOT-A-CODE');
    await L.submit(page, 'form[action*="/coupon?"]');
    await L.expectSees(page, 'This code is not valid', 'the pay page after a wrong code');

    // paying through the test button
    await L.submit(page, 'form[action*="/simulate?"]');
    await L.expectSees(page, 'the payment went through', 'the payment status page');
    await L.expectSees(page, 'Paid', 'the payment status page');

    await L.open(page, '/student/enrollments');
    await L.expectSees(page, 'Programming Course 1', 'the enrolments page');
    await L.expectSees(page, 'Paid', 'the enrolments page');
  } finally {
    await browser.close();
  }
};
