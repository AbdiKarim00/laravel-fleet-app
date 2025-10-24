import { defineConfig } from 'vitest/config'
import react from '@vitejs/plugin-react'
import { resolve } from 'path'

export default defineConfig({
  plugins: [react()],
  test: {
    environment: 'jsdom',
    setupFiles: ['./resources/js/test/setup.ts'],
    globals: true,
    css: true,
    reporters: ['verbose', 'html', 'json'],
    outputFile: {
      html: './tests/frontend/coverage/index.html',
      json: './tests/frontend/results/results.json',
    },
    coverage: {
      provider: 'v8',
      reporter: ['text', 'json', 'html', 'lcov'],
      reportsDirectory: './tests/frontend/coverage',
      exclude: [
        'node_modules/',
        'tests/',
        'public/',
        'vendor/',
        'storage/',
        '**/*.d.ts',
        '**/*.config.{ts,js}',
        '**/test/**',
        '**/__tests__/**',
        '**/*.test.{ts,tsx}',
        '**/*.spec.{ts,tsx}',
      ],
      include: ['resources/js/**/*.{ts,tsx}'],
      thresholds: {
        global: {
          branches: 80,
          functions: 80,
          lines: 80,
          statements: 80,
        },
      },
    },
    include: [
      'resources/js/**/*.{test,spec}.{ts,tsx}',
      'resources/js/test/**/*.{test,spec}.{ts,tsx}',
    ],
    exclude: [
      'node_modules',
      'dist',
      'public/build',
      'vendor',
      'storage',
    ],
    testTimeout: 10000,
    hookTimeout: 10000,
    teardownTimeout: 10000,
    isolate: true,
    pool: 'forks',
    poolOptions: {
      forks: {
        singleFork: true,
      },
    },
  },
  resolve: {
    alias: {
      '@': resolve(__dirname, './resources/js'),
      '@/components': resolve(__dirname, './resources/js/components'),
      '@/pages': resolve(__dirname, './resources/js/pages'),
      '@/layouts': resolve(__dirname, './resources/js/layouts'),
      '@/lib': resolve(__dirname, './resources/js/lib'),
      '@/types': resolve(__dirname, './resources/js/types'),
      '@/hooks': resolve(__dirname, './resources/js/hooks'),
      '@/test': resolve(__dirname, './resources/js/test'),
    },
  },
  define: {
    global: 'globalThis',
  },
})