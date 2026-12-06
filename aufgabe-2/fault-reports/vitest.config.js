import { defineConfig } from 'vitest/config';

// Tests for the browser scripts in resources/js, run with "npm test". Vitest
// reads this file instead of vite.config.js, so Laravel's Vite plugin (only
// needed to build the app) stays out of the tests.
export default defineConfig({
    test: {
        // A simulated browser page (jsdom), so the scripts find their HTML.
        environment: 'jsdom',
        include: ['tests/js/**/*.test.js'],
    },
});
