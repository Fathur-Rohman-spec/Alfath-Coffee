import { createApp } from 'vue'
import NotaPreview from './NotaPreview.vue'
import notaCss from './nota.css?inline'
import type { NotaData } from './types'

/**
 * Cetak nota. Antarmuka ini sengaja satu fungsi supaya cara mencetak bisa
 * diganti nanti (printer thermal langsung, aplikasi perantara, dll.) tanpa
 * mengubah halaman yang memanggilnya (keputusan T10).
 *
 * Versi 1: render nota ke iframe tersembunyi lalu window.print().
 */
export async function printNota(data: NotaData): Promise<void> {
  const host = document.createElement('div')
  const app = createApp(NotaPreview, { toko: data.toko, order: data.order })
  app.mount(host)
  // Alamat gambar relatif ("/storage/...") dijadikan absolut agar terbaca di iframe.
  const html = host.innerHTML
    .replaceAll('src="/', `src="${location.origin}/`)
    // Inline filter as a fallback for print engines that omit the stylesheet filter.
    .replaceAll('class="logo"', 'class="logo" style="filter: grayscale(100%); -webkit-filter: grayscale(100%)"')
  app.unmount()

  const iframe = document.createElement('iframe')
  iframe.setAttribute('aria-hidden', 'true')
  iframe.style.cssText = 'position:fixed;right:0;bottom:0;width:0;height:0;border:0'
  document.body.appendChild(iframe)

  const doc = iframe.contentDocument
  const win = iframe.contentWindow
  if (!doc || !win) {
    iframe.remove()
    throw new Error('Tidak dapat menyiapkan jendela cetak.')
  }

  doc.open()
  doc.write(
    `<!doctype html><html><head><meta charset="utf-8"><title>Nota ${data.order.nomor_order}</title>` +
      `<style>${notaCss}</style></head><body style="margin:0">${html}</body></html>`,
  )
  doc.close()

  // Tunggu logo selesai dimuat supaya ikut tercetak.
  await Promise.all(
    Array.from(doc.images).map((img) =>
      img.complete ? Promise.resolve() : new Promise<void>((r) => { img.onload = img.onerror = () => r() }),
    ),
  )

  win.addEventListener('afterprint', () => iframe.remove(), { once: true })
  win.focus()
  win.print()
  // Cadangan bila afterprint tidak terpicu (beberapa peramban).
  setTimeout(() => iframe.remove(), 60_000)
}
