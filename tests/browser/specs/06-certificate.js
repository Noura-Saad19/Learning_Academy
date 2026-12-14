'use strict';

const L = require('../lib');

/**
 * The approved student opens every lesson, marks them finished, is issued a
 * certificate, downloads it as a PDF, and a stranger can verify the code.
 */
module.exports = async function certificate() {
  const { studentEmail, studentPassword } = L.readState();
  const browser = await L.launch();
  const page = await browser.newPage();

  try {
    await L.signIn(page, 'student', studentEmail, studentPassword);

    // nothing is issued before the course is finished
    await L.open(page, '/student/certificates');
    await L.expectSees(page, 'No certificates yet', 'the certificate list before finishing');

    await L.open(page, '/student/courses/19');
    const lessons = await page.evaluate(() => [...new Set([...document.querySelectorAll('a[href*="/student/lessons/"]')].map((a) => a.getAttribute('href')))]);
    if (lessons.length === 0) {
      throw new Error('The approved student sees no lessons on the trainer course');
    }

    for (const lesson of lessons) {
      await L.open(page, lesson);
      await L.submit(page, 'form[action$="/complete"]');
      await L.expectSees(page, 'Lesson marked as finished', 'a lesson page after finishing it');
    }

    await L.open(page, '/student/courses/19');
    await L.expectSees(page, '100%', 'the course page after finishing every lesson');

    await L.open(page, '/student/certificates');
    await L.expectSees(page, 'Valid', 'the certificate list');
    const body = await L.text(page);
    const code = (body.match(/[A-Z0-9]{4}-[A-Z0-9]{4}-[A-Z0-9]{4}/) || [])[0];
    if (!code) {
      throw new Error('No certificate code was printed on the certificate list');
    }

    // open the certificate itself, then its download
    const showHref = await page.evaluate(() => {
      const link = [...document.querySelectorAll('a')].find((a) => /\/student\/certificates\/\d+$/.test(a.getAttribute('href') || ''));
      return link ? link.getAttribute('href') : null;
    });
    if (!showHref) {
      throw new Error('The certificate list offered no way to open the certificate');
    }
    await L.open(page, showHref);
    await L.expectSees(page, 'Certificate of completion', 'the certificate page');

    // the PDF is a PDF
    const pdf = await page.evaluate(async () => {
      const link = [...document.querySelectorAll('a')].find((a) => /\/download$/.test(a.getAttribute('href') || ''));
      if (!link) return null;
      const response = await fetch(link.getAttribute('href'), { credentials: 'same-origin' });
      const buffer = await response.arrayBuffer();
      return { status: response.status, type: response.headers.get('content-type'), magic: String.fromCharCode(...new Uint8Array(buffer).slice(0, 4)) };
    });

    if (!pdf || pdf.status !== 200 || pdf.magic !== '%PDF') {
      throw new Error('The certificate download did not answer with a PDF: ' + JSON.stringify(pdf));
    }

    // and anybody can check it without an account
    await L.open(page, '/student/logout').catch(() => null);
    const verified = await L.open(page, '/verify/' + code.replace(/-/g, ''));
    await L.expectSees(page, 'This certificate is genuine', 'the public verification page');
    L.writeState({ certificateCode: code, verified: verified.status === 200 });
  } finally {
    await browser.close();
  }
};
