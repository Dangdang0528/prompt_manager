/** @type {import('tailwindcss').Config} */
export default {
  content: [
    "./index.html",
    "./src/**/*.{vue,js,ts,jsx,tsx}",
  ],
  theme: {
    extend: {
      colors: {
        primary: '#5DC994',
        'primary-light': 'rgba(93, 201, 148, 0.15)',
        fg: '#1A1E1C',
        muted: '#6B7A72',
        border: '#E3EBE6',
        bg: '#F4F7F5',
        surface: '#FFFFFF'
      }
    },
  },
  plugins: [],
}
