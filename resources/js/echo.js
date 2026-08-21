import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

const state = window.__restaurantRealtime ??= {
    enabled: false,
    configured: false,
    connected: false,
    state: 'disabled',
    lastConnectedAt: null,
    lastDisconnectedAt: null,
    bindings: {},
};

const dispatchState = () => {
    const { bindings, ...publicState } = state;

    window.dispatchEvent(new CustomEvent('restaurant:realtime-state', {
        detail: publicState,
    }));
};

const metaConfig = () => {
    const meta = document.querySelector('meta[name="restaurant-realtime"]');

    if (!meta || meta.dataset.enabled !== '1') {
        return null;
    }

    return {
        key: meta.dataset.key,
        host: meta.dataset.host || window.location.hostname,
        port: meta.dataset.port || '8080',
        scheme: meta.dataset.scheme || (window.location.protocol === 'https:' ? 'https' : 'http'),
    };
};

const viteConfig = () => ({
    key: import.meta.env.VITE_REVERB_APP_KEY,
    host: import.meta.env.VITE_REVERB_HOST || window.location.hostname,
    port: import.meta.env.VITE_REVERB_PORT || '8080',
    scheme: import.meta.env.VITE_REVERB_SCHEME || (window.location.protocol === 'https:' ? 'https' : 'http'),
});

const hasUsableConfig = (config) => Boolean(
    config
    && config.key
    && config.host
    && config.port
    && ['http', 'https'].includes(String(config.scheme).toLowerCase())
);

const updateConnectionState = (nextState) => {
    state.state = nextState;
    state.connected = nextState === 'connected';

    if (state.connected) {
        state.lastConnectedAt = Date.now();
        window.__echoUnavailable = false;
    } else if (['disconnected', 'unavailable', 'failed'].includes(nextState)) {
        state.lastDisconnectedAt = Date.now();
        window.__echoUnavailable = true;
    }

    dispatchState();
};

export const initializeEcho = () => {
    if (window.Echo) {
        return window.Echo;
    }

    const config = metaConfig() || viteConfig();
    state.enabled = Boolean(metaConfig());
    state.configured = hasUsableConfig(config);

    if (!state.configured) {
        state.state = 'unconfigured';
        window.__echoUnavailable = true;
        dispatchState();
        return null;
    }

    try {
        window.Pusher = Pusher;
        window.Echo = new Echo({
            broadcaster: 'reverb',
            key: config.key,
            wsHost: config.host,
            wsPort: Number(config.port),
            wssPort: Number(config.port),
            forceTLS: String(config.scheme).toLowerCase() === 'https',
            enabledTransports: ['ws', 'wss'],
            disableStats: true,
        });

        const connection = window.Echo?.connector?.pusher?.connection;

        if (connection?.bind) {
            ['connecting', 'connected', 'unavailable', 'failed', 'disconnected'].forEach((name) => {
                connection.bind(name, () => updateConnectionState(name));
            });

            connection.bind('error', (error) => {
                window.__echoError = error;
                if (!state.connected) {
                    updateConnectionState('error');
                }
            });

            updateConnectionState(connection.state || 'connecting');
        } else {
            updateConnectionState('connecting');
        }

        return window.Echo;
    } catch (error) {
        window.__echoUnavailable = true;
        window.__echoError = error;
        state.state = 'failed';
        state.connected = false;
        dispatchState();
        console.warn('Echo/Reverb no esta disponible. La interfaz seguira funcionando con polling.', error);

        return null;
    }
};

window.restaurantRealtimeConnected = () => Boolean(window.__restaurantRealtime?.connected);

window.restaurantRealtimeListen = (channelName, eventName, scopeKey, callback) => {
    if (!window.Echo || !channelName || !eventName || !scopeKey || typeof callback !== 'function') {
        return null;
    }

    const bindingKey = `${channelName}|${eventName}`;
    const bindings = state.bindings ??= {};
    const binding = bindings[bindingKey] ??= {
        callbacks: {},
        listening: false,
    };

    binding.callbacks[scopeKey] = callback;

    if (!binding.listening) {
        window.Echo.channel(channelName).listen(eventName, (payload) => {
            Object.values(binding.callbacks).forEach((handler) => {
                try {
                    handler(payload);
                } catch (error) {
                    console.error('Error en listener realtime del restaurante.', error);
                }
            });
        });

        binding.listening = true;
    }

    return () => {
        delete binding.callbacks[scopeKey];
    };
};
