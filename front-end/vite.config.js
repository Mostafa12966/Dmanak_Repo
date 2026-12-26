import react from '@vitejs/plugin-react'
import { defineConfig } from 'vite'

// https://vite.dev/config/
// VITE_BASE lets a static host serve the app from a sub-path, e.g. a GitHub
// Pages project site: VITE_BASE=/damanak/ npm run build
export default defineConfig({
  base: process.env.VITE_BASE || '/',
  devtools: {
    // Remove this `apply` property to enable devtools for build as well
    apply: 'serve',
  },
  plugins: [react()],
})
