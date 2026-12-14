'use strict';

const L = require('../lib');

/** A visitor with no account can read the catalogue and is sent to sign in for anything else. */
module.exports = async function visitor() {
  const browser = await L.launch();
  const page = await browser.newPage();

  try {
    await L.open(page, '/');
    await L.expectSees(page, 'Choose A Course', 'the homepage');

    // the catalogue narrows, and says so when nothing matches
    await L.open(page, '/category/1');
    await L.expectSees(page, 'Programming Course 1', 'the Programming category');
    await L.open(page, '/category/1?q=zzzznothing');
    await L.expectSees(page, 'No course matches these filters yet', 'an empty filter result');

    // a course page states the fee and offers the account route, not a form
    await L.open(page, '/category/1/course/1');
    const coursePage = await L.text(page);
    if (!/Course Fee/.test(coursePage) || !/[0-9][0-9,]* EGP/.test(coursePage)) {
      throw new Error('The course page did not state its fee: ' + page.url());
    }
    await L.expectSees(page, 'Sign in to request a place', 'the course page');

    // the three areas are closed to a visitor
    const guards = [
      ['/dashboard', '/dashboard/login'],
      ['/student/enrollments', '/student/login'],
      ['/trainer', '/trainer/login'],
    ];

    for (const [from, to] of guards) {
      const result = await L.open(page, from);
      if (!result.url.endsWith(to)) {
        throw new Error('A visitor reaching ' + from + ' should land on ' + to + ', landed on ' + result.url);
      }
    }

    // a missing page is a real 404 page, not a blank screen
    const missing = await L.open(page, '/category/9999');
    if (missing.status !== 404) {
      throw new Error('A missing category should answer 404, answered ' + missing.status);
    }
    await L.expectSees(page, 'We could not find that page', 'the 404 page');

    // the language switch flips the layout
    await L.open(page, '/language/ar');
    const direction = await page.evaluate(() => document.documentElement.getAttribute('dir'));
    if (direction !== 'rtl') {
      throw new Error('The Arabic site should be rtl, was ' + direction);
    }
    await L.open(page, '/language/en');
  } finally {
    await browser.close();
  }
};
