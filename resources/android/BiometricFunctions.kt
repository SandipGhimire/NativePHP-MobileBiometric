package com.sandip.plugins.biometric

import androidx.biometric.BiometricManager
import androidx.biometric.BiometricPrompt
import androidx.core.content.ContextCompat
import androidx.fragment.app.FragmentActivity
import com.nativephp.mobile.bridge.BridgeFunction
import com.nativephp.mobile.bridge.BridgeResponse
import com.nativephp.mobile.utils.NativeActionCoordinator
import org.json.JSONObject

object BiometricFunctions {

    private const val COMPLETED_EVENT = "Sandip\\Biometric\\Native\\Events\\Biometric\\Completed"

    class Prompt(private val activity: FragmentActivity) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            val id = parameters["id"] as? String
            val title = parameters["title"] as? String ?: "Authenticate"
            val subtitle = parameters["subtitle"] as? String
            val cancelText = parameters["cancelText"] as? String ?: "Cancel"
            val allowDeviceCredential = parameters["allowDeviceCredential"] as? Boolean ?: false

            val authenticators = if (allowDeviceCredential) {
                BiometricManager.Authenticators.BIOMETRIC_STRONG or
                    BiometricManager.Authenticators.BIOMETRIC_WEAK or
                    BiometricManager.Authenticators.DEVICE_CREDENTIAL
            } else {
                BiometricManager.Authenticators.BIOMETRIC_STRONG or
                    BiometricManager.Authenticators.BIOMETRIC_WEAK
            }

            val availability = BiometricManager.from(activity).canAuthenticate(authenticators)
            if (availability != BiometricManager.BIOMETRIC_SUCCESS) {
                val (code, message) = describeUnavailable(availability)
                return BridgeResponse.error(code, message)
            }

            activity.runOnUiThread {
                val executor = ContextCompat.getMainExecutor(activity)

                val callback = object : BiometricPrompt.AuthenticationCallback() {
                    override fun onAuthenticationSucceeded(result: BiometricPrompt.AuthenticationResult) {
                        complete(success = true, message = null, id = id)
                    }

                    override fun onAuthenticationError(errorCode: Int, errString: CharSequence) {
                        val userInitiated = errorCode == BiometricPrompt.ERROR_USER_CANCELED ||
                            errorCode == BiometricPrompt.ERROR_NEGATIVE_BUTTON ||
                            errorCode == BiometricPrompt.ERROR_CANCELED
                        complete(success = false, message = if (userInitiated) null else errString.toString(), id = id)
                    }

                    override fun onAuthenticationFailed() {
                    }
                }

                val builder = BiometricPrompt.PromptInfo.Builder()
                    .setTitle(title)
                    .apply { subtitle?.let { setSubtitle(it) } }
                    .setAllowedAuthenticators(authenticators)

                if (!allowDeviceCredential) {
                    builder.setNegativeButtonText(cancelText)
                }

                BiometricPrompt(activity, executor, callback).authenticate(builder.build())
            }

            return BridgeResponse.success(mapOf("started" to true))
        }

        private fun complete(success: Boolean, message: String?, id: String?) {
            val payload = JSONObject()
            payload.put("success", success)
            if (id != null) payload.put("id", id)
            if (message != null) payload.put("message", message)
            NativeActionCoordinator.dispatchEvent(activity, COMPLETED_EVENT, payload.toString())
        }

        private fun describeUnavailable(availability: Int): Pair<String, String> = when (availability) {
            BiometricManager.BIOMETRIC_ERROR_NO_HARDWARE ->
                "NO_HARDWARE" to "This device has no biometric hardware."
            BiometricManager.BIOMETRIC_ERROR_HW_UNAVAILABLE ->
                "HW_UNAVAILABLE" to "Biometric hardware is currently unavailable."
            BiometricManager.BIOMETRIC_ERROR_NONE_ENROLLED ->
                "NONE_ENROLLED" to "No fingerprint or face is enrolled on this device."
            BiometricManager.BIOMETRIC_ERROR_SECURITY_UPDATE_REQUIRED ->
                "SECURITY_UPDATE_REQUIRED" to "A security update is required before biometrics can be used."
            BiometricManager.BIOMETRIC_ERROR_UNSUPPORTED ->
                "UNSUPPORTED" to "Biometric authentication is not supported on this device."
            else ->
                "UNAVAILABLE" to "Biometric authentication is not available."
        }
    }
}
