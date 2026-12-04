// ritual-ui-flow spec: the home page screens. The page only sends action names (and the share
// name); every stick, throw and draw count comes from the server (FLOW-REQ-007).
import axios from 'axios';

const MEDITATE_SECONDS = 60;

function readStrings() {
    const el = document.getElementById('ui-strings');

    return el ? JSON.parse(el.textContent) : { locale: 'en', strings: {} };
}

/**
 * @param {import('alpinejs').Alpine} Alpine
 * @param {{ draw: () => any, toss: () => any, cabinet: () => any }} scene animations, or null without WebGL
 */
export function registerRitual(Alpine, scene) {
    const { locale, strings } = readStrings();

    Alpine.data('ritual', () => ({
        locale,
        screen: 'home', // home | meditating | drawing | drawn | throwing | result | finding | fortune | exhausted
        state: null,
        stick: null,
        outcome: null,
        fortune: null,
        showEnglish: false,
        remaining: MEDITATE_SECONDS,
        timer: null,
        busy: false,
        error: '',
        shareName: '',
        shareUrl: '',

        t(key, params = {}) {
            const text = key.split('.').reduce((node, part) => (node ? node[part] : undefined), strings);
            if (typeof text !== 'string') {
                return key;
            }

            return text.replace(/:([a-z_]+)/g, (match, name) => (name in params ? params[name] : match));
        },

        attempt() {
            return this.state ? this.t('ritual.attempt', { draw: this.state.draws, max: this.state.max_draws }) : '';
        },

        async call(method, url, data) {
            this.error = '';
            try {
                const response = await axios({ method, url, data, headers: { Accept: 'application/json' } });

                return response.data;
            } catch (e) {
                if (e.response?.status === 409 && e.response.data?.state) {
                    this.state = e.response.data.state;
                }
                this.error = e.response?.data?.message || 'Something went wrong. Please try again.';
                throw e;
            }
        },

        async begin() {
            if (this.busy) return;
            this.busy = true;
            try {
                this.state = await this.call('post', '/ritual/start');
                this.fortune = null;
                this.shareUrl = '';
                this.screen = 'meditating';
                this.remaining = MEDITATE_SECONDS;
                clearInterval(this.timer);
                this.timer = setInterval(() => {
                    this.remaining -= 1;
                    if (this.remaining <= 0) {
                        this.ready();
                    }
                }, 1000);
            } finally {
                this.busy = false;
            }
        },

        async ready() {
            clearInterval(this.timer);
            await this.drawStick();
        },

        async drawStick() {
            if (this.busy) return;
            this.busy = true;
            try {
                this.screen = 'drawing';
                this.outcome = null;
                const toss = scene.toss();
                if (toss && toss.phase !== 'hidden') {
                    try { toss.hide(); } catch { /* still moving */ }
                }
                this.state = await this.call('post', '/ritual/draw');
                this.stick = this.state.stick;
                const draw = scene.draw();
                if (draw) {
                    await draw.play(this.stick);
                }
                if (toss) {
                    await toss.show();
                }
                this.screen = 'drawn';
            } catch {
                this.screen = 'home';
            } finally {
                this.busy = false;
            }
        },

        async throwBlocks() {
            if (this.busy || !this.state?.can_throw) return;
            this.busy = true;
            try {
                this.screen = 'throwing';
                const toss = scene.toss();
                if (toss && toss.phase === 'rest') {
                    await toss.reset();
                }
                this.state = await this.call('post', '/ritual/throw');
                this.outcome = this.state.throw.outcome;
                if (toss) {
                    await toss.play(this.state.throw);
                }
                this.screen = this.state.phase === 'exhausted' ? 'exhausted' : 'result';
            } catch {
                this.screen = 'drawn';
            } finally {
                this.busy = false;
            }
        },

        async getSlip() {
            if (this.busy) return;
            this.busy = true;
            try {
                this.screen = 'finding';
                this.fortune = await this.call('get', '/ritual/fortune');
                const cabinet = scene.cabinet();
                if (cabinet) {
                    await cabinet.play(this.fortune);
                }
                this.screen = 'fortune';
            } catch {
                this.screen = 'result';
            } finally {
                this.busy = false;
            }
        },

        async share() {
            if (this.busy) return;
            this.busy = true;
            try {
                const data = await this.call('post', '/ritual/share', { name: this.shareName });
                this.shareUrl = data.url;
            } catch {
                // error message already shown
            } finally {
                this.busy = false;
            }
        },

        async leave() {
            if (this.busy) return;
            this.busy = true;
            clearInterval(this.timer);
            try {
                this.state = await this.call('post', '/ritual/leave');
            } catch {
                // fall through to home anyway
            }
            const toss = scene.toss();
            if (toss && toss.phase !== 'hidden') {
                try { toss.hide(); } catch { /* still moving */ }
            }
            const cabinet = scene.cabinet();
            if (cabinet && cabinet.phase !== 'idle') {
                try { await cabinet.reset(); } catch { /* still moving */ }
            }
            const draw = scene.draw();
            if (draw && draw.phase !== 'idle') {
                try { await draw.reset(); } catch { /* still moving */ }
            }
            this.screen = 'home';
            this.stick = null;
            this.outcome = null;
            this.fortune = null;
            this.shareUrl = '';
            this.shareName = '';
            this.busy = false;
        },
    }));
}
