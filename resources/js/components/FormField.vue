<template>
    <DefaultField :field="field" :errors="errors" :show-help-text="false" :full-width-content="true">
        <template #field>
            <p v-if="!field.blockId" class="fp-note">Salvează banda mai întâi (Creează), apoi previzualizarea și chat-ul AI devin disponibile.</p>
            <div v-else class="fp-launch">
                <button type="button" class="fp-open" @click="openDrawer">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z" /><circle cx="12" cy="12" r="3" />
                        <path d="M19 3v3M17.5 4.5h3" />
                    </svg>
                    Previzualizare &amp; AI
                </button>
                <span v-if="proposal" class="fp-badge">Propunere AI în așteptare</span>
            </div>

            <Teleport to="body">
                <div v-show="open && field.blockId" class="fp-overlay" @mousedown.self="closeDrawer">
                    <aside ref="drawer" class="fp-drawer" role="dialog" aria-modal="true" aria-label="Previzualizare și AI" @keydown="onDrawerKey">
                        <header class="fp-head">
                            <strong>Previzualizare &amp; AI</strong>
                            <span v-if="loading" class="fp-muted">Se încarcă…</span>
                            <span v-if="proposal" class="fp-badge">Propunere AI (nesalvată)</span>
                            <span v-if="changedCount" class="fp-badge fp-badge--changes">{{ changedCount }} {{ changedCount === 1 ? 'modificare nesalvată' : 'modificări nesalvate' }}</span>
                            <button type="button" class="fp-btn fp-btn--primary fp-save" title="Închide și salvează banda (Actualizează & Continuă Editarea)" @click="save">Salvează</button>
                            <button ref="closeBtn" type="button" class="fp-close" aria-label="Închide" @click="closeDrawer">×</button>
                        </header>

                        <div class="fp-body">
                            <section class="fp-main">
                                <div class="fp-bar">
                                    <div class="fp-group">
                                        <button v-for="d in devices" :key="d.width" type="button" class="fp-btn" :class="{ 'fp-btn--on': width === d.width }" @click="width = d.width">{{ d.label }}</button>
                                    </div>
                                    <button type="button" class="fp-btn" @click="refresh">Reîncarcă</button>
                                    <button type="button" class="fp-btn" :class="{ 'fp-btn--on': chrome }" :aria-pressed="chrome ? 'true' : 'false'" title="Arată banda în contextul header-ului și footer-ului site-ului" @click="toggleChrome">Header/footer</button>
                                </div>
                                <div ref="frame" class="fp-frame">
                                    <iframe
                                        ref="iframe"
                                        class="fp-iframe"
                                        title="Previzualizare bandă"
                                        :srcdoc="srcdoc"
                                        :style="{ width: width + 'px', height: frameHeight + 'px', transform: 'scale(' + scale + ')', left: offsetLeft + 'px' }"
                                        @load="onFrameLoad"
                                    ></iframe>
                                </div>
                            </section>

                            <section class="fp-side">
                                <div v-if="field.locales.length > 1" class="fp-row">
                                    <label class="fp-label">Limbă</label>
                                    <div class="fp-group">
                                        <button v-for="l in field.locales" :key="l" type="button" class="fp-btn" :class="{ 'fp-btn--on': locale === l }" @click="locale = l">{{ l.toUpperCase() }}</button>
                                    </div>
                                </div>

                                <div class="fp-row">
                                    <label class="fp-label">Editare directă</label>
                                    <div class="fp-bar">
                                        <button type="button" class="fp-btn" :class="{ 'fp-btn--on': texting }" title="Editezi direct textul din previzualizare (chei {{s:…}} și titlu/subtitlu/buton)" @click="toggleText">
                                            {{ texting ? 'Editare text: activă' : 'Editare text' }}
                                        </button>
                                    </div>
                                </div>

                                <div class="fp-row">
                                    <label class="fp-label">Instrucțiune pentru AI</label>
                                    <textarea
                                        v-model="instruction"
                                        rows="5"
                                        class="fp-input fp-text"
                                        placeholder="ex. fă titlul hero mai mic și adaugă un subtitlu"
                                        @keydown.ctrl.enter.prevent="send"
                                        @keydown.meta.enter.prevent="send"
                                    ></textarea>
                                </div>
                                <div class="fp-row">
                                    <select v-model="model" class="fp-input fp-select">
                                        <option v-for="m in models" :key="m.id" :value="m.id">{{ m.label }}</option>
                                    </select>
                                </div>
                                <div class="fp-bar">
                                    <button type="button" class="fp-btn" :class="{ 'fp-btn--on': picking }" @click="togglePick">
                                        {{ picking ? 'Alege un element în previzualizare…' : 'Alege element' }}
                                    </button>
                                    <span v-if="picked" class="fp-chip">
                                        &lt;{{ picked.tag }}&gt; {{ picked.text }}
                                        <button type="button" class="fp-x" title="Șterge selecția" @click="picked = null">×</button>
                                    </span>
                                </div>
                                <div class="fp-bar">
                                    <button type="button" class="fp-btn fp-btn--primary" :disabled="sending || !instruction.trim()" @click="send">
                                        {{ sending ? 'AI lucrează…' : 'Trimite' }}
                                    </button>
                                </div>
                                <p v-if="error" class="fp-error">{{ error }}</p>
                                <p v-if="warning" class="fp-error">{{ warning }}</p>

                                <div v-if="proposal" class="fp-proposal">
                                    <strong>Propunere AI</strong>
                                    <span class="fp-muted">
                                        {{ proposal.model }} · {{ proposal.tokens }} tokeni · ${{ proposal.cost }}<template v-if="proposal.scope"> · doar elementul ales</template><template v-if="proposal.attempts > 1"> · {{ proposal.attempts }} încercări</template>
                                    </span>
                                    <div class="fp-bar">
                                        <button type="button" class="fp-btn fp-btn--primary" @click="accept">Acceptă</button>
                                        <button type="button" class="fp-btn" @click="discard">Renunță</button>
                                    </div>
                                    <span class="fp-muted">Acceptarea modifică doar formularul; se salvează cu butonul Update.</span>
                                </div>
                                <p class="fp-muted fp-hint">Modificările ajung în formular; se salvează cu «Salvează».</p>
                            </section>
                        </div>
                    </aside>
                </div>
            </Teleport>
        </template>
    </DefaultField>
</template>

<script>
import { FormField, HandlesValidationErrors } from 'laravel-nova'

const BASE = '/nova-vendor/freeform-preview'

export default {
    mixins: [FormField, HandlesValidationErrors],

    props: ['resourceName', 'resourceId', 'field'],

    data() {
        return {
            devices: [
                { label: 'Desktop', width: 1440 },
                { label: 'Tabletă', width: 768 },
                { label: 'Mobil', width: 390 },
            ],
            width: 1440,
            containerWidth: 0,
            containerHeight: 0,
            open: false,
            changed: {},
            warning: '',
            flushDone: null,
            previousOverflow: '',
            locale: null,
            html: '',
            strings: null,
            srcdoc: '',
            chrome: true,
            loading: false,
            timer: null,
            instruction: '',
            models: [],
            model: '',
            picking: false,
            texting: false,
            editing: false,
            dirty: false,
            picked: null,
            sending: false,
            error: '',
            proposal: null,
            resizeObserver: null,
        }
    },

    computed: {
        scale() {
            return this.containerWidth ? Math.min(1, this.containerWidth / this.width) : 1
        },
        changedCount() {
            return Object.keys(this.changed).length
        },
        frameHeight() {
            return Math.max(300, Math.round((this.containerHeight || 700) / this.scale))
        },
        offsetLeft() {
            return Math.max(0, Math.round((this.containerWidth - this.width * this.scale) / 2))
        },
    },

    watch: {
        width() {
            this.picking = false
        },
        locale() {
            this.queue()
        },
    },

    created() {
        this.html = this.field.html || ''
        this.locale = this.field.locales[0]
        try {
            this.chrome = localStorage.getItem('ff-preview-chrome') !== '0'
        } catch (e) {
            this.chrome = true
        }
        Nova.$on('html-change', this.onHtml)
        Nova.$on('freeform-strings:state', this.onStrings)
        window.addEventListener('message', this.onMessage)
    },

    mounted() {
        if (!this.field.blockId) {
            return
        }
        this.loadModels()
        this.$nextTick(() => {
            if (this.$refs.frame) {
                const measure = () => {
                    this.containerWidth = this.$refs.frame ? this.$refs.frame.clientWidth : 0
                    this.containerHeight = this.$refs.frame ? this.$refs.frame.clientHeight : 0
                }
                measure()
                this.resizeObserver = new ResizeObserver(measure)
                this.resizeObserver.observe(this.$refs.frame)
            }
        })
        document.addEventListener('keydown', this.onDocumentKey)
    },

    beforeUnmount() {
        Nova.$off('html-change', this.onHtml)
        Nova.$off('freeform-strings:state', this.onStrings)
        window.removeEventListener('message', this.onMessage)
        document.removeEventListener('keydown', this.onDocumentKey)
        this.unlockScroll()
        clearTimeout(this.timer)
        if (this.resizeObserver) {
            this.resizeObserver.disconnect()
        }
    },

    methods: {
        setInitialValue() {},

        openDrawer() {
            this.open = true
            this.lockScroll()
            this.$nextTick(() => {
                if (this.$refs.closeBtn) {
                    this.$refs.closeBtn.focus()
                }
                if (this.dirty || !this.srcdoc) {
                    this.dirty = false
                    this.render()
                }
            })
        },

        async closeDrawer() {
            await this.flush()
            this.open = false
            this.picking = false
            this.postMode()
            this.unlockScroll()
        },

        // Closes the drawer and runs Nova's own "Actualizează & Continuă Editarea" submit (validation + normal flow).
        async save() {
            await this.closeDrawer()
            const button = document.querySelector('[dusk="update-and-continue-editing-button"]')
            if (!button) {
                this.open = true
                this.lockScroll()
                this.warning = 'Nu găsesc butonul de salvare Nova; folosește «Actualizează» din formular.'
                return
            }
            this.changed = {}
            button.click()
        },

        // Asks the iframe to post any pending (debounced / focused) text edit, and waits for the confirmation.
        flush() {
            const win = this.$refs.iframe && this.$refs.iframe.contentWindow
            if (!win || !this.srcdoc) {
                return Promise.resolve()
            }
            return new Promise((resolve) => {
                const timeout = setTimeout(() => finish(), 700)
                const finish = () => {
                    clearTimeout(timeout)
                    this.flushDone = null
                    this.$nextTick(resolve)
                }
                this.flushDone = finish
                win.postMessage({ type: 'ff-flush' }, window.location.origin)
            })
        },

        lockScroll() {
            this.previousOverflow = document.body.style.overflow
            document.body.style.overflow = 'hidden'
        },

        unlockScroll() {
            if (document.body.style.overflow === 'hidden') {
                document.body.style.overflow = this.previousOverflow
            }
        },

        onDocumentKey(event) {
            if (this.open && event.key === 'Escape') {
                event.preventDefault()
                this.closeDrawer()
            }
        },

        // Focus trap: Tab / Shift+Tab cycle inside the drawer.
        onDrawerKey(event) {
            if (event.key !== 'Tab' || !this.$refs.drawer) {
                return
            }
            const items = [...this.$refs.drawer.querySelectorAll('button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])')].filter((el) => !el.disabled && el.offsetParent !== null)
            if (!items.length) {
                return
            }
            const first = items[0]
            const last = items[items.length - 1]
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault()
                last.focus()
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault()
                first.focus()
            }
        },

        fill() {},

        onHtml(html) {
            this.html = typeof html === 'string' ? html : ''
            this.queue()
        },

        onStrings(payload) {
            this.strings = payload.values
            this.queue()
        },

        queue() {
            if (this.proposal) {
                return
            }
            if (this.editing || !this.open) {
                this.dirty = true
                return
            }
            clearTimeout(this.timer)
            this.timer = setTimeout(this.render, 600)
        },

        refresh() {
            this.render()
        },

        async toggleChrome() {
            await this.flush()
            this.chrome = !this.chrome
            try {
                localStorage.setItem('ff-preview-chrome', this.chrome ? '1' : '0')
            } catch (e) {}
            this.editing = false
            this.render()
        },

        async render(override = null) {
            if (!this.field.blockId) {
                return
            }
            await this.flush()
            // Only the latest render may land: a slower earlier one (e.g. the heavier chrome render) is aborted / ignored.
            if (this.renderController) {
                this.renderController.abort()
            }
            const controller = new AbortController()
            this.renderController = controller
            const seq = (this.renderSeq = (this.renderSeq || 0) + 1)
            this.loading = true
            try {
                const response = await Nova.request().post(
                    `${BASE}/${this.field.blockId}`,
                    {
                        html: override ? override.html : this.html,
                        strings: override ? override.strings : this.strings,
                        locale: this.locale,
                        mode: this.texting ? 'text' : null,
                        fields: this.bandFields(),
                        chrome: this.chrome ? 1 : 0,
                    },
                    { responseType: 'text', transformResponse: [(d) => d], signal: controller.signal }
                )
                if (seq === this.renderSeq) {
                    this.srcdoc = response.data
                }
            } catch (e) {
                if (seq === this.renderSeq && !(e && (e.name === 'CanceledError' || e.code === 'ERR_CANCELED'))) {
                    this.error = 'Previzualizarea a eșuat: ' + (e.response && e.response.status ? 'HTTP ' + e.response.status : e.message)
                }
            } finally {
                if (seq === this.renderSeq) {
                    this.loading = false
                }
            }
        },

        async loadModels() {
            try {
                const response = await Nova.request().get(`${BASE}/models`)
                this.models = response.data.options || []
                this.model = response.data.default || (this.models[0] && this.models[0].id) || ''
            } catch (e) {
                this.models = []
            }
        },

        onFrameLoad() {
            this.postMode()
        },

        postMode() {
            const win = this.$refs.iframe && this.$refs.iframe.contentWindow
            if (win) {
                win.postMessage({ type: 'ff-mode', select: this.picking, text: this.texting }, window.location.origin)
            }
        },

        async togglePick() {
            this.picking = !this.picking
            if (this.picking && this.texting) {
                await this.flush()
                this.texting = false
                this.editing = false
                this.render()
                return
            }
            this.postMode()
        },

        async toggleText() {
            await this.flush()
            this.texting = !this.texting
            if (this.texting) {
                this.picking = false
            }
            // Text mode renders the band WITHOUT motion (`data-motion-force="off"`, see level.js), so reload either way.
            this.editing = false
            this.render()
        },

        onMessage(event) {
            const win = this.$refs.iframe && this.$refs.iframe.contentWindow
            if (!win || event.source !== win || event.origin !== window.location.origin || !event.data) {
                return
            }
            const type = event.data.type
            if (type === 'ff-flushed') {
                if (this.flushDone) {
                    this.flushDone()
                }
                return
            }
            if (type === 'ff-focus') {
                this.editing = true
                return
            }
            if (type === 'ff-blur') {
                this.editing = false
                if (this.dirty) {
                    this.dirty = false
                    this.render()
                }
                return
            }
            if (type === 'ff-text') {
                this.applyText(event.data)
                return
            }
            if (type !== 'ff-select') {
                return
            }
            this.picked = { pv: event.data.pv, tag: event.data.tag, text: event.data.text }
            this.picking = false
            this.postMode()
        },

        // Inline text edit from the iframe: `{{s:key}}` → FreeformStrings (freeform-strings:set); band fields → the Nova input.
        applyText(data) {
            const locale = data.locale
            if (!this.field.locales.includes(locale)) {
                return
            }
            this.dirty = true
            if (data.key) {
                const values = JSON.parse(JSON.stringify(this.strings || {}))
                values[locale] = { ...(values[locale] || {}), [data.key]: data.text }
                this.strings = values
                Nova.$emit('freeform-strings:set', { values })
                this.changed = { ...this.changed, [`${locale}:s:${data.key}`]: true }
            } else if (['title', 'subtitle', 'button_name'].includes(data.field)) {
                if (this.setBandField(data.field, locale, data.text)) {
                    this.warning = ''
                    this.changed = { ...this.changed, [`${locale}:${data.field}`]: true }
                } else {
                    this.warning = `Nu am putut scrie «${data.field}» (${locale}) în formular: câmpul nu a fost găsit sau nu e editabil ca text. Modificarea nu a fost aplicată.`
                }
            }
        },

        // The translatable Nova inputs are `{field}-{default|locale}-translatable-field` (one per locale, in locale order);
        // ids repeat for same-named fields elsewhere in the form (e.g. product groups), so only visible inputs count.
        findBandInput(field, locale) {
            const inputs = [...document.querySelectorAll(`input[id^="${field}-"][id$="-translatable-field"], textarea[id^="${field}-"][id$="-translatable-field"]`)].filter((i) => i.offsetParent !== null || i.closest('[style*="display: none"]') === null)
            const visible = inputs.filter((i) => i.offsetParent !== null)
            const pool = visible.length ? visible : inputs
            return pool.find((i) => i.id.includes(`-${locale}-`)) || (pool.length === this.field.locales.length ? pool[this.field.locales.indexOf(locale)] : pool[0]) || null
        },

        setBandField(field, locale, text) {
            const input = this.findBandInput(field, locale)
            if (!input) {
                return false
            }
            input.value = text
            input.dispatchEvent(new Event('input', { bubbles: true }))

            return input.value === text
        },

        // Unsaved values of the band's own fields, sent with the draft so a reload keeps them.
        bandFields() {
            const out = {}
            this.field.locales.forEach((locale) => {
                out[locale] = {}
                ;['title', 'subtitle', 'button_name', 'url'].forEach((field) => {
                    const input = this.findBandInput(field, locale)
                    if (input) {
                        out[locale][field] = input.value
                    }
                })
            })

            return out
        },

        async send() {
            if (this.sending || !this.instruction.trim()) {
                return
            }
            this.sending = true
            this.error = ''
            try {
                const response = await Nova.request().post(`${BASE}/${this.field.blockId}/edit`, {
                    html: this.html,
                    strings: this.strings || {},
                    instruction: this.instruction,
                    pv: this.picked ? this.picked.pv : null,
                    model: this.model,
                })
                this.proposal = response.data
                await this.render({ html: response.data.html, strings: response.data.strings })
            } catch (e) {
                this.error = (e.response && e.response.data && e.response.data.message) || e.message || 'Cererea a eșuat.'
            } finally {
                this.sending = false
            }
        },

        // Writes the proposal into the form only (Code field + FreeformStrings); persists on Nova's Update.
        accept() {
            const proposal = this.proposal
            const editor = this.codeMirror()
            if (!editor) {
                this.error = 'Nu găsesc editorul HTML din formular.'
                return
            }
            this.proposal = null
            this.changed = { ...this.changed, html: true }
            Nova.$emit('freeform-strings:set', { values: proposal.strings })
            editor.getDoc().setValue(proposal.html)
            this.instruction = ''
            this.picked = null
            this.queue()
        },

        discard() {
            this.proposal = null
            this.render()
        },

        // The CodeMirror instance of the `html` Code field (the textarea sits right before the CodeMirror wrapper).
        codeMirror() {
            const wrappers = [...document.querySelectorAll('.CodeMirror')]
            const wrapper = wrappers.find((w) => {
                const t = w.previousElementSibling
                return t && /(^|[-_])html([-_]|$)/i.test(t.id || t.name || '')
            })
            return wrapper ? wrapper.CodeMirror : null
        },
    },
}
</script>

<style scoped>
.fp-launch { display: flex; align-items: center; gap: 12px; }
.fp-open {
    display: inline-flex; align-items: center; gap: 8px; padding: 10px 20px; border: 0; border-radius: 8px; cursor: pointer;
    font-weight: bold; color: #fff;
    background: linear-gradient(135deg, #0f172a, #2563eb, #9333ea, #06b6d4); background-size: 400% 400%; animation: fpGlow 6s infinite linear;
}
@keyframes fpGlow { 0% { background-position: 0% 50%; } 50% { background-position: 100% 50%; } 100% { background-position: 0% 50%; } }

/* Theme: light by default, dark when Nova puts class="dark" on <html>. */
.fp-overlay {
    --fp-bg: #ffffff; --fp-fg: rgb(var(--colors-gray-900, 17 24 39)); --fp-muted: rgb(var(--colors-gray-500, 107 114 128)); --fp-border: rgb(var(--colors-gray-200, 229 231 235));
    --fp-input-bg: #ffffff; --fp-input-fg: rgb(var(--colors-gray-900, 17 24 39)); --fp-btn-bg: rgb(var(--colors-gray-100, 243 244 246)); --fp-btn-hover: rgb(var(--colors-gray-200, 229 231 235));
    --fp-on-bg: rgb(var(--colors-primary-100, 219 234 254)); --fp-chip-bg: rgb(var(--colors-primary-100, 219 234 254)); --fp-badge-bg: #fef3c7; --fp-badge-fg: #92400e; --fp-error: #b91c1c;
    position: fixed; inset: 0; z-index: 100000; background: rgba(2, 6, 23, 0.55); display: flex; justify-content: flex-end; color: var(--fp-fg);
}
.fp-drawer {
    width: 98vw; height: 100%; display: flex; flex-direction: column; background: var(--fp-bg); color: var(--fp-fg);
    box-shadow: -8px 0 32px rgba(0, 0, 0, 0.45);
}
.fp-head { display: flex; align-items: center; gap: 12px; padding: 12px 16px; border-bottom: 1px solid var(--fp-border); }
.fp-close { border: 0; background: none; color: inherit; font-size: 28px; line-height: 1; cursor: pointer; padding: 0 6px; }
.fp-save { margin-left: auto; }
.fp-body { flex: 1; min-height: 0; display: flex; }
.fp-main { flex: 1; min-width: 0; display: flex; flex-direction: column; padding: 12px 16px; }
.fp-side { width: 340px; flex: none; overflow-y: auto; padding: 12px 16px; border-left: 1px solid var(--fp-border); }
@media (max-width: 900px) {
    .fp-body { flex-direction: column; overflow-y: auto; }
    .fp-side { width: auto; border-left: 0; border-top: 1px solid var(--fp-border); overflow: visible; }
    .fp-main { min-height: 60vh; flex: none; }
}
.fp-frame { position: relative; flex: 1; min-height: 0; overflow: hidden; border: 1px solid var(--fp-border); border-radius: 6px; background: #fff; }
.fp-iframe { position: absolute; top: 0; border: 0; transform-origin: top left; display: block; background: #fff; }
.fp-bar { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; margin-bottom: 10px; }
.fp-group { display: inline-flex; gap: 4px; }
.fp-row { margin-bottom: 12px; }
.fp-btn { padding: 5px 12px; border: 1px solid var(--fp-border); border-radius: 6px; background: var(--fp-btn-bg); color: var(--fp-fg); cursor: pointer; font-size: 13px; }
.fp-btn:hover { background: var(--fp-btn-hover); }
.fp-btn--on { background: var(--fp-on-bg); border-color: #3b82f6; }
.fp-btn--primary { background: #2563eb; border-color: #2563eb; color: #fff; }
.fp-btn--primary:hover { background: #1d4ed8; }
.fp-btn:disabled { opacity: 0.5; cursor: default; }
.fp-label { display: block; font-size: 12px; margin-bottom: 4px; color: var(--fp-muted); }
.fp-input { width: 100%; padding: 8px 10px; border: 1px solid var(--fp-border); border-radius: 6px; background: var(--fp-input-bg); color: var(--fp-input-fg); font-size: 14px; }
.fp-input::placeholder { color: var(--fp-muted); opacity: 0.8; }
.fp-text { min-height: 110px; resize: vertical; }
.fp-chip { display: inline-flex; align-items: center; gap: 6px; padding: 2px 8px; border-radius: 10px; background: var(--fp-chip-bg); font-size: 12px; }
.fp-x { border: 0; background: none; color: inherit; cursor: pointer; font-size: 14px; }
.fp-proposal { display: flex; flex-direction: column; gap: 8px; margin-top: 10px; padding: 10px; border: 1px solid #3b82f6; border-radius: 6px; }
.fp-badge { padding: 2px 8px; border-radius: 10px; background: var(--fp-badge-bg); color: var(--fp-badge-fg); font-size: 12px; }
.fp-muted { font-size: 12px; color: var(--fp-muted); }
.fp-hint { margin-top: 16px; }
.fp-error { color: var(--fp-error); font-size: 13px; margin-top: 8px; }
.fp-note { opacity: 0.7; }
</style>

<style>
/* Dark variant: unscoped on purpose (selector starts at <html>); Nova puts class="dark" on <html>. */
html.dark .fp-overlay {
    --fp-bg: rgb(var(--colors-gray-900, 17 24 39)); --fp-fg: rgb(var(--colors-gray-100, 243 244 246)); --fp-muted: rgb(var(--colors-gray-400, 156 163 175)); --fp-border: rgb(var(--colors-gray-700, 55 65 81));
    --fp-input-bg: rgb(var(--colors-gray-950, 3 7 18)); --fp-input-fg: rgb(var(--colors-gray-100, 243 244 246)); --fp-btn-bg: rgb(var(--colors-gray-800, 31 41 55)); --fp-btn-hover: rgb(var(--colors-gray-700, 55 65 81));
    --fp-on-bg: rgba(59, 130, 246, 0.3); --fp-chip-bg: rgba(59, 130, 246, 0.3); --fp-badge-bg: rgba(245, 158, 11, 0.3); --fp-badge-fg: #fde68a; --fp-error: #f87171;
}
</style>
