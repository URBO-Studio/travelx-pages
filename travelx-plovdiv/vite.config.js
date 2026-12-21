import react from '@vitejs/plugin-react'
import tailwindcss from '@tailwindcss/vite'
import { defineConfig, loadEnv } from 'vite'

// The site lives under a sub-path in production (travelx.bg/plovdiv/).
// VITE_BASE_PATH comes from .env / .env.production and must start and end with "/".
export default defineConfig(({ mode }) => {
  const env = loadEnv(mode, process.cwd(), '')
  return {
    base: env.VITE_BASE_PATH || '/',
    plugins: [react(), tailwindcss()],
    // public/assets/ mirrors the original /plovdiv/assets/; keep Vite's bundles out of it.
    build: { assetsDir: 'static' },
  }
})
