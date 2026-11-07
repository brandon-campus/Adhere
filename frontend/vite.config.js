import { defineConfig } from 'vite'
import tailwindcss from '@tailwindcss/vite'
import { globSync } from 'node:fs'
import { resolve } from 'node:path'

// Multi-página: cada .html es una pantalla (luego será una vista Blade).
const input = Object.fromEntries(
  globSync(['*.html', 'paciente/*.html', 'clinico/*.html']).map((f) => [f.replace(/\.html$/, ''), resolve(import.meta.dirname, f)])
)

export default defineConfig({
  plugins: [tailwindcss()],
  build: { rollupOptions: { input } },
  server: { host: true },
})
