// ESLint flat config (ESLint 9).
// Informational only in CI (continue-on-error) so it never blocks existing work.
import pluginVue from 'eslint-plugin-vue'
import globals from 'globals'
import configPrettier from 'eslint-config-prettier'

export default [
  // Vue 3 "essential" ruleset — a conservative baseline that catches real bugs
  // without enforcing opinionated style (style is left to Prettier).
  ...pluginVue.configs['flat/essential'],

  {
    files: ['src/**/*.{js,vue}'],
    languageOptions: {
      ecmaVersion: 'latest',
      sourceType: 'module',
      globals: {
        ...globals.browser,
      },
    },
    rules: {
      // Keep the baseline quiet so the report focuses on genuine issues.
      // Allow intentionally-unused catch bindings (e.g. `catch (e) { /* ignore */ }`)
      // and underscore-prefixed args/vars. These are deliberate, not dead code.
      'no-unused-vars': ['warn', {
        argsIgnorePattern: '^_',
        varsIgnorePattern: '^_',
        caughtErrors: 'none',
      }],
      'no-console': 'off',
      // Page/view components are intentionally single-word (route names); this
      // rule is stylistic and would flag every view, so it is disabled.
      'vue/multi-word-component-names': 'off',
      // Route transitions wrap a dynamic <component :is> that toggles by route
      // change, not by v-if/v-show — a valid pattern this rule mis-flags.
      'vue/require-toggle-inside-transition': 'off',
    },
  },

  // Node-context config files.
  {
    files: ['*.config.js', 'vite.config.js', 'tests/**/*.js'],
    languageOptions: {
      ecmaVersion: 'latest',
      sourceType: 'module',
      globals: {
        ...globals.node,
      },
    },
  },

  // Turn off ESLint rules that conflict with Prettier formatting.
  configPrettier,

  {
    ignores: ['dist/**', 'node_modules/**', 'public/**', 'coverage/**'],
  },
]
