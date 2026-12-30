import { useState } from "react";
import axios from "@/Utilities/axios";

const useCredentialCopy = (showNotification) => {
    const [copyingSecretId, setCopyingSecretId] = useState(null);

    const copyToClipboard = async (value, fieldName) => {
        const alertFieldName = String(fieldName || "").toUpperCase();

        if (typeof value !== "string" || !value.trim()) {
            showNotification(`${alertFieldName} is empty.`, "warning");
            return;
        }

        try {
            await navigator.clipboard.writeText(value);
            showNotification(`${alertFieldName} copied to clipboard.`);
        } catch (error) {
            console.error("Clipboard copy error:", error);
            showNotification(
                "Unable to access the clipboard. Check your browser permissions.",
                "error",
            );
        }
    };

    const copySecret = async (credentialId) => {
        if (copyingSecretId !== null) return;

        setCopyingSecretId(credentialId);

        try {
            const response = await axios.post(
                `credentials/${credentialId}/reveal`,
            );
            const secret = response.data.secret;

            if (typeof secret !== "string") {
                throw new Error("Invalid secret response.");
            }

            await navigator.clipboard.writeText(secret);
            showNotification("Secret copied to clipboard.");
        } catch (error) {
            console.error("Credential reveal failed.");

            const status = error.response?.status;
            const message =
                status === 401
                    ? "Please sign in again."
                    : status === 403
                      ? "You are not authorized to access this secret."
                      : status === 404
                        ? "Credential not found."
                        : status === 429
                          ? "Too many requests. Please try again later."
                          : "Unable to copy the secret. Please try again.";

            showNotification(message, "error");
        } finally {
            setCopyingSecretId(null);
        }
    };

    return { copyToClipboard, copySecret, copyingSecretId };
};

export default useCredentialCopy;
