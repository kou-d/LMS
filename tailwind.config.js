module.exports = {
  content: [
    "./**/*.php",
    "./assets/js/**/*.js"
  ],
  theme: {
    extend: {
      colors: {
        "primary": "#00236f",
        "on-primary": "#ffffff",
        "secondary-fixed": "#e1e2e4",
        "surface-container-high": "#e9e7ef",
        "surface": "#faf8ff",
        "tertiary": "#4b1c00",
        "error-container": "#ffdad6",
        "background": "#faf8ff",
        "surface-variant": "#e3e1e9",
        "outline-variant": "#c5c5d3",
        "on-surface": "#1a1b21",
        "on-surface-variant": "#444651",
        "secondary-container": "#dee0e2",
        "surface-container": "#eeedf4",
        "surface-container-low": "#f4f3fa",
        "primary-fixed": "#dce1ff",
        "primary-fixed-dim": "#b6c4ff",
        "inverse-surface": "#2f3036",
        "on-tertiary-fixed": "#341100",
        "inverse-primary": "#b6c4ff",
        "surface-container-highest": "#e3e1e9",
        "primary-container": "#1e3a8a",
        "error": "#ba1a1a",
        "on-error": "#ffffff",
        "success": "#15803d",
        "on-success": "#ffffff"
      },
      spacing: {
        'gutter': '24px',
        'stack-lg': '32px',
        'stack-md': '16px',
        'stack-sm': '8px',
      },
      borderRadius: {
        'xl': '12px',
        '2xl': '16px',
      }
    },
  },
  plugins: [
    require('@tailwindcss/forms'),
  ],
}
