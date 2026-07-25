import Foundation
import LocalAuthentication

enum BiometricFunctions {

    static let completedEvent = "Sandip\\Biometric\\Native\\Events\\Biometric\\Completed"

    class Prompt: BridgeFunction {
        func execute(parameters: [String: Any]) throws -> [String: Any] {
            let id = parameters["id"] as? String
            let reason = parameters["subtitle"] as? String
                ?? parameters["title"] as? String
                ?? "Authenticate to continue"
            let allowDeviceCredential = parameters["allowDeviceCredential"] as? Bool ?? false

            let context = LAContext()
            if let cancelText = parameters["cancelText"] as? String {
                context.localizedCancelTitle = cancelText
            }

            let policy: LAPolicy = allowDeviceCredential
                ? .deviceOwnerAuthentication
                : .deviceOwnerAuthenticationWithBiometrics

            var evalError: NSError?
            guard context.canEvaluatePolicy(policy, error: &evalError) else {
                let (code, message) = BiometricFunctions.describeUnavailable(evalError)
                return BridgeResponse.error(code: code, message: message)
            }

            context.evaluatePolicy(policy, localizedReason: reason) { success, authenticationError in
                let payload: [String: Any?] = [
                    "success": success,
                    "id": id,
                    "message": success ? nil : BiometricFunctions.describeFailure(authenticationError),
                ]
                LaravelBridge.shared.send?(BiometricFunctions.completedEvent, payload)
            }

            return BridgeResponse.success(data: ["started": true])
        }
    }

    private static func describeUnavailable(_ error: NSError?) -> (String, String) {
        guard let laError = error as? LAError else {
            return ("UNAVAILABLE", "Biometric authentication is not available on this device.")
        }

        switch laError.code {
        case .biometryNotAvailable:
            return ("HW_UNAVAILABLE", "Biometric hardware is currently unavailable.")
        case .biometryNotEnrolled:
            return ("NONE_ENROLLED", "No Face ID or Touch ID is enrolled on this device.")
        case .biometryLockout:
            return ("LOCKED_OUT", "Biometric authentication is temporarily locked. Use the device passcode to unlock it.")
        case .passcodeNotSet:
            return ("PASSCODE_NOT_SET", "Set a device passcode to use biometric authentication.")
        default:
            return ("UNAVAILABLE", laError.localizedDescription)
        }
    }

    private static func describeFailure(_ error: Error?) -> String? {
        guard let laError = error as? LAError else {
            return error?.localizedDescription
        }

        switch laError.code {
        case .userCancel, .systemCancel, .appCancel:
            return nil
        case .userFallback:
            return "User chose to enter the device passcode instead."
        case .biometryLockout:
            return "Too many attempts. Biometric authentication is temporarily locked."
        default:
            return laError.localizedDescription
        }
    }
}
