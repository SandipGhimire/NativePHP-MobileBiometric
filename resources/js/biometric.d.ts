export interface BridgeError extends Error {
  code?: string;
}

export interface PromptStartedResult {
  started: true;
}

export interface BiometricCompletedPayload {
  success: boolean;
  id: string | null;
  message: string | null;
}

export declare class PendingBiometricPrompt implements PromiseLike<
  PromptStartedResult | undefined
> {
  id(id: string): this;
  event(eventClass: string): this;
  title(title: string): this;
  subtitle(subtitle: string): this;
  cancelText(cancelText: string): this;
  allowDeviceCredential(allow?: boolean): this;
  then<TResult1 = PromptStartedResult | undefined, TResult2 = never>(
    onfulfilled?:
      | ((
          value: PromptStartedResult | undefined,
        ) => TResult1 | PromiseLike<TResult1>)
      | undefined
      | null,
    onrejected?:
      | ((reason: BridgeError) => TResult2 | PromiseLike<TResult2>)
      | undefined
      | null,
  ): PromiseLike<TResult1 | TResult2>;
}

export declare const Biometrics: {
  prompt(): PendingBiometricPrompt;
};

export declare const Biometric: typeof Biometrics;

export declare const Events: {
  Biometric: {
    Completed: "Sandip\\Biometric\\Native\\Events\\Biometric\\Completed";
  };
};

export declare function On(
  eventName: typeof Events.Biometric.Completed,
  callback: (payload: BiometricCompletedPayload, eventName: string) => void,
): void;
export declare function On(
  eventName: string,
  callback: (payload: any, eventName: string) => void,
): void;

export declare function Off(
  eventName: typeof Events.Biometric.Completed,
  callback: (payload: BiometricCompletedPayload, eventName: string) => void,
): void;
export declare function Off(
  eventName: string,
  callback: (payload: any, eventName: string) => void,
): void;

declare const _default: {
  Biometric: typeof Biometric;
  Biometrics: typeof Biometrics;
  On: typeof On;
  Off: typeof Off;
  Events: typeof Events;
  PendingBiometricPrompt: typeof PendingBiometricPrompt;
};

export default _default;
