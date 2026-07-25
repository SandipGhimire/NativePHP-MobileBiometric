const baseUrl = '/_native/api/call';

async function bridgeCall(method, params = {}) {
    const response = await fetch(baseUrl, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
        },
        body: JSON.stringify({ method, params }),
    });

    const result = await response.json();

    if (result.status === 'error') {
        const error = new Error(result.message || 'Biometric prompt could not be started.');
        error.code = result.code;
        throw error;
    }

    return result.data;
}

class PendingBiometricPrompt {
    constructor() {
        this._id = null;
        this._event = null;
        this._title = null;
        this._subtitle = null;
        this._cancelText = null;
        this._allowDeviceCredential = false;
        this._started = false;
    }

    id(id) {
        this._id = id;
        return this;
    }

    event(eventClass) {
        this._event = eventClass;
        return this;
    }

    title(title) {
        this._title = title;
        return this;
    }

    subtitle(subtitle) {
        this._subtitle = subtitle;
        return this;
    }

    cancelText(cancelText) {
        this._cancelText = cancelText;
        return this;
    }

    allowDeviceCredential(allow = true) {
        this._allowDeviceCredential = allow;
        return this;
    }

    then(resolve, reject) {
        if (this._started) {
            return resolve();
        }
        this._started = true;

        const params = {};
        if (this._id) params.id = this._id;
        if (this._event) params.event = this._event;
        if (this._title) params.title = this._title;
        if (this._subtitle) params.subtitle = this._subtitle;
        if (this._cancelText) params.cancelText = this._cancelText;
        if (this._allowDeviceCredential) params.allowDeviceCredential = this._allowDeviceCredential;

        return bridgeCall('Biometrics.Prompt', params).then(resolve, reject);
    }
}

export const Biometrics = {
    prompt: () => new PendingBiometricPrompt(),
};

export const Biometric = Biometrics;

export { PendingBiometricPrompt };

const _eventListeners = {};
let _listenerInstalled = false;

function installListener() {
    if (_listenerInstalled) {
        return;
    }

    document.addEventListener('native-event', (e) => {
        const eventName = e.detail.event.replace(/^(\\)+/, '');
        const payload = e.detail.payload;
        (_eventListeners[eventName] || []).forEach((callback) => callback(payload, eventName));
    });

    _listenerInstalled = true;
}

export function On(eventName, callback) {
    installListener();
    (_eventListeners[eventName] ??= []).push(callback);
}

export function Off(eventName, callback) {
    if (_eventListeners[eventName]) {
        _eventListeners[eventName] = _eventListeners[eventName].filter((cb) => cb !== callback);
    }
}

export const Events = {
    Biometric: {
        Completed: 'Sandip\\Biometric\\Native\\Events\\Biometric\\Completed',
    },
};

export default { Biometric, Biometrics, On, Off, Events, PendingBiometricPrompt };
