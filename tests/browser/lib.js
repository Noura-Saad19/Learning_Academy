'use strict';

/**
 * Helpers shared by the specs.
 *
 * The suite drives the real pages in Chrome, so every helper is a browser
 * action: open a page, read what a person would read, type into a field, press
 * a button, screenshot a failure.
 */

const fs = require('fs');
const path = require('path');
const puppeteer = require('puppeteer-core');

const BASE = (process.env.APP_URL || 'http://127.0.0.1:8000').replace(/\/$/, '');
const SHOTS = process.env.SHOT_DIR || path.join(__dirname, 'screenshots');
const STATE = process.env.STATE_FILE || path.join(__dirname, '.state.json');

fs.mkdirSync(SHOTS, { recursive: true });

/** Launch Chrome: PUPPETEER_EXECUTABLE_PATH, or the usual system path. */
async function launch() {
  const executablePath = process.env.PUPPETEER_EXECUTABLE_PATH
    || ['/usr/bin/google-chrome', '/usr/bin/google-chrome-stable', '/usr/bin/chromium']
      .find((p) => fs.existsSync(p));

  if (!executablePath) {
    throw new Error('No Chrome found. Set PUPPETEER_EXECUTABLE_PATH.');
  }

  return puppeteer.launch({
    executablePath,
    headless: true,
    args: ['--no-sandbox', '--disable-dev-shm-usage'],
    defaultViewport: { width: 1440, height: 1000 },
  });
}

function url(pathname) {
  return pathname.startsWith('http') ? pathname : BASE + pathname;
}

async function open(page, pathname) {
  const response = await page.goto(url(pathname), { waitUntil: 'domcontentloaded', timeout: 30000 });
  return { status: response ? response.status() : 0, url: page.url() };
}

async function text(page) {
  return page.evaluate(() => document.body.innerText.replace(/\n{3,}/g, '\n\n').trim());
}

async function sees(page, needle) {
  return (await text(page)).includes(needle);
}

async function expectSees(page, needle, where) {
  const body = await text(page);
  if (!body.includes(needle)) {
    const snippet = body.replace(/\s+/g, ' ').slice(0, 400);
    throw new Error('Expected to see "' + needle + '" on ' + (where || page.url()) + '\nThe page said: ' + snippet);
  }
}

async function expectNotSees(page, needle, where) {
  const body = await text(page);
  if (body.includes(needle)) {
    throw new Error('Did not expect to see "' + needle + '" on ' + (where || page.url()));
  }
}

async function fill(page, selector, value) {
  await page.waitForSelector(selector, { visible: true, timeout: 15000 });
  await page.click(selector, { clickCount: 3 });
  await page.type(selector, value);
}

/** Submit a form the way a person does: press its button, wait for the answer. */
async function submit(page, selector) {
  await page.waitForSelector(selector, { timeout: 15000 });
  await Promise.all([
    page.waitForNavigation({ waitUntil: 'domcontentloaded', timeout: 30000 }).catch(() => null),
    page.evaluate((sel) => {
      const form = document.querySelector(sel);
      const button = form.querySelector('[type=submit], button:not([type=button])');
      if (button) button.click();
      else form.submit();
    }, selector),
  ]);
}

async function signIn(page, role, email, password) {
  const paths = { student: '/student/login', trainer: '/trainer/login', admin: '/dashboard/login' };
  await open(page, paths[role]);
  await fill(page, 'input[name=email]', email);
  await fill(page, 'input[name=password]', password);
  await submit(page, 'form');
  return page.url();
}

async function screenshot(page, name) {
  const file = path.join(SHOTS, name.replace(/[^a-zA-Z0-9._-]/g, '_') + '.png');
  await page.screenshot({ path: file, fullPage: true });
  return file;
}

function readState() {
  try { return JSON.parse(fs.readFileSync(STATE, 'utf8')); } catch (e) { return {}; }
}

function writeState(patch) {
  fs.writeFileSync(STATE, JSON.stringify(Object.assign(readState(), patch), null, 2));
}

module.exports = {
  BASE, SHOTS, launch, open, text, sees, expectSees, expectNotSees, fill, submit, signIn, screenshot, readState, writeState,
};
