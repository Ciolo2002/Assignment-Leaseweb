// Copied into frontend/ by "make setup-jest".
// Jest runs Angular tests in jsdom: no browser, no Chromium, docker-friendly.
module.exports = {
  preset: 'jest-preset-angular',
  testEnvironment: 'jsdom',
  setupFilesAfterEnv: ['<rootDir>/setup-jest.ts'],
};
