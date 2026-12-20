import js from '@eslint/js';
import globals from 'globals';

// ESLint with its recommended rules (pipeline step 1, linting): the browser
// scripts, their tests and the build configs. Formatting is not checked for
// JavaScript (Task 3, decision 6).
export default [
    { ignores: ['public/build/**', 'vendor/**'] },
    js.configs.recommended,
    {
        // The scripts run in the browser.
        files: ['resources/js/**/*.js'],
        languageOptions: { globals: globals.browser },
    },
    {
        // The tests run in Node with a simulated browser page (jsdom).
        files: ['tests/js/**/*.js'],
        languageOptions: { globals: { ...globals.browser, ...globals.node } },
    },
    {
        // vite.config.js, vitest.config.js and this file run in Node.
        files: ['*.config.js'],
        languageOptions: { globals: globals.node },
    },
];
