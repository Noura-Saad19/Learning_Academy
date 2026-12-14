'use strict';

/**
 * Runs the browser specs in order and stops at the first failure.
 *
 * The specs walk one journey: a visitor looks around, a student signs up and
 * pays, a trainer writes a lesson, an admin answers the request, then the
 * student finishes the course and verifies the certificate. Later specs rely on
 * what earlier ones did, so the order is fixed and the run stops on a failure
 * rather than carrying on into a half-built state.
 */

const fs = require('fs');
const path = require('path');

const SPECS = [
  '01-visitor.js',
  '02-signup.js',
  '03-pay.js',
  '04-trainer.js',
  '05-admin.js',
  '06-certificate.js',
];

(async () => {
  const stateFile = path.join(__dirname, '.state.json');
  if (fs.existsSync(stateFile)) fs.unlinkSync(stateFile);

  const results = [];
  let failed = 0;

  for (const spec of SPECS) {
    const started = Date.now();
    try {
      await require(path.join(__dirname, 'specs', spec))();
      results.push({ spec, ok: true });
      console.log('ok   ' + spec + ' (' + (Date.now() - started) + 'ms)');
    } catch (error) {
      failed += 1;
      results.push({ spec, ok: false, error: String((error && error.message) || error) });
      console.log('FAIL ' + spec + ' (' + (Date.now() - started) + 'ms)');
      console.log(String((error && error.stack) || error));
      break;
    }
  }

  const passed = results.length - failed;
  console.log('\n' + passed + '/' + SPECS.length + ' specs passed' + (failed ? ', run stopped at the first failure' : ''));

  if (failed) process.exit(1);
})();
