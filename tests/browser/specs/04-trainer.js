'use strict';

const L = require('../lib');

/** A trainer writes a lesson on their own course and cannot reach anybody else's. */
module.exports = async function trainer() {
  const browser = await L.launch();
  const page = await browser.newPage();

  try {
    const landed = await L.signIn(page, 'trainer', 'trainer@learningacademy.test', 'LocalTrainerDemo-2026');
    if (!landed.endsWith('/trainer')) {
      throw new Error('The trainer should land on /trainer, landed on ' + landed);
    }
    await L.expectSees(page, 'Trainer Demo Workshop', 'the trainer dashboard');

    // on a freshly seeded database the course has no lessons and says so; a
    // second run against the same database finds the lesson it wrote before
    await L.open(page, '/trainer/courses/19/lessons');
    const lessonsPage = await L.text(page);
    if (!lessonsPage.includes('No lessons yet') && !lessonsPage.includes('Browser lesson')) {
      throw new Error('The lesson list showed neither an empty state nor the lesson this suite writes');
    }

    await L.open(page, '/trainer/courses/19/lessons/create');
    await L.fill(page, 'input[name=title]', 'Browser lesson');
    await page.click('input[name=kind][value="text"]');
    await L.fill(page, 'textarea[name=body]', 'Written by the browser suite, so the student has something to finish.');
    await page.select('select[name=visibility]', 'published');
    await L.submit(page, 'form[action$="/lessons"]');

    await L.expectSees(page, 'Browser lesson', 'the lesson list after adding one');
    await L.expectSees(page, 'Published', 'the lesson list after adding one');

    // a lesson on a file the academy refuses, because the bytes say PDF and the field says video
    // is covered by the unit suite; here the point is the boundary between trainers
    const otherCourse = await L.open(page, '/trainer/courses/1');
    if (otherCourse.status !== 404) {
      throw new Error("Another trainer's course should answer 404, answered " + otherCourse.status);
    }

    // the progress page reads the class, and starts empty
    await L.open(page, '/trainer/courses/19/progress');
    await L.expectSees(page, 'PROGRESS', 'the progress page');
    await L.expectSees(page, 'Never opened a lesson', 'the progress page before the student starts');
  } finally {
    await browser.close();
  }
};
