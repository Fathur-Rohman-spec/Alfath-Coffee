import { beforeAll, beforeEach, describe, expect, it, vi } from 'vitest'
import { flushPromises, mount } from '@vue/test-utils'
import InstallApp from '@/components/InstallApp.vue'
import { pantauInstalasi, terpasang } from '@/pwa/install'

describe('Instalasi ALFATH', () => {
  beforeAll(pantauInstalasi)
  beforeEach(() => { terpasang.value = false })

  it('menangkap prompt sebelum login, tidak mengirim form, dan memakai prompt sekali', async () => {
    const prompt = vi.fn().mockResolvedValue(undefined)
    const event = Object.assign(new Event('beforeinstallprompt', { cancelable: true }), {
      prompt, userChoice: Promise.resolve({ outcome: 'dismissed' }),
    })
    window.dispatchEvent(event)
    const w = mount(InstallApp)
    expect(event.defaultPrevented).toBe(true)
    expect(w.get('button').attributes('type')).toBe('button')
    await w.get('button').trigger('click')
    await flushPromises()
    expect(prompt).toHaveBeenCalledOnce()
    expect(terpasang.value).toBe(false)
    w.unmount()

    const profil = mount(InstallApp, { props: { ringkas: true } })
    const dialog = document.querySelector('dialog')!
    dialog.showModal = vi.fn()
    await profil.get('button').trigger('click')
    await flushPromises()
    expect(dialog.showModal).toHaveBeenCalledOnce()
    expect(prompt).toHaveBeenCalledOnce()
    profil.unmount()
  })

  it('menyembunyikan tombol di login dan profil saat instalasi selesai', async () => {
    const login = mount(InstallApp)
    const profil = mount(InstallApp, { props: { ringkas: true } })
    window.dispatchEvent(new Event('appinstalled'))
    await flushPromises()
    expect(login.find('button').exists()).toBe(false)
    expect(profil.find('button').exists()).toBe(false)
    login.unmount()
    profil.unmount()
  })
})
