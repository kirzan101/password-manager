import { useState } from "react";
import { Alert, Box } from "@mui/material";
import { router } from "@inertiajs/react";
import {
    CModal,
    CIconButton,
    CPasswordField,
    CButtonClose,
    CButtonSubmit,
} from "@/Components";

const EditCredentialSecret = ({
    credential,
    can,
    canManageAccess,
    errors = {},
    onSuccess,
    open: controlledOpen,
    onOpenChange,
    renderTrigger = true,
}) => {
    const [internalOpen, setInternalOpen] = useState(false);
    const open = controlledOpen ?? internalOpen;
    const [secret, setSecret] = useState("");
    const [updating, setUpdating] = useState(false);
    const [error, setError] = useState("");

    const canUpdate = can.includes("update-credentials") && canManageAccess;

    const handleClose = () => {
        if (!updating) {
            if (onOpenChange) onOpenChange(false);
            else setInternalOpen(false);
            setSecret("");
            setError("");
        }
    };

    const handleOpen = () => {
        if (canUpdate) {
            if (onOpenChange) onOpenChange(true);
            else setInternalOpen(true);
        }
    };

    const handleSubmit = (event) => {
        event.preventDefault();

        if (!secret.trim()) {
            setError("Secret is required.");
            return;
        }

        router.put(
            `/credentials/update-secret/${credential.id}`,
            { secret },
            {
                preserveScroll: true,
                onBefore: () => {
                    setUpdating(true);
                    setError("");
                },
                onSuccess: (page) => {
                    if (page.props.flash?.success) {
                        if (onOpenChange) onOpenChange(false);
                        else setInternalOpen(false);
                        setSecret("");
                        onSuccess?.();
                    } else {
                        setError(
                            page.props.flash?.error ||
                                "Unable to update the credential secret.",
                        );
                    }
                },
                onError: (validationErrors) =>
                    setError(
                        Object.values(validationErrors)[0] ||
                            errors.secret ||
                            "Unable to update the credential secret.",
                    ),
                onCancel: () =>
                    setError("The update secret request was cancelled."),
                onFinish: () => setUpdating(false),
            },
        );
    };

    return (
        <>
            {renderTrigger && (
                <CIconButton
                    icon="VpnKeyIcon"
                    color="iconColor"
                    size="small"
                    tooltip={
                        canUpdate
                            ? "Edit credential secret"
                            : "You can't edit this credential"
                    }
                    aria-label="Edit credential secret"
                    disabled={!canUpdate}
                    sx={{ m: 0 }}
                    onClick={handleOpen}
                />
            )}

            <CModal
                title="Edit credential secret"
                titleIcon="VpnKeyIcon"
                width={450}
                open={open}
                onClose={handleClose}
            >
                <form onSubmit={handleSubmit}>
                    <CPasswordField
                        sx={{ my: 2 }}
                        label="New secret"
                        id="credential-secret"
                        name="secret"
                        value={secret}
                        onChange={(event) => setSecret(event.target.value)}
                        error={!!error}
                        helperText={error}
                        autoComplete="new-password"
                    />
                    {error && (
                        <Alert severity="error" sx={{ mt: 2 }}>
                            {error}
                        </Alert>
                    )}
                    <Box
                        sx={{
                            display: "flex",
                            justifyContent: "flex-end",
                            mt: 2,
                        }}
                    >
                        <CButtonClose
                            disabled={updating}
                            onClick={handleClose}
                        />
                        <CButtonSubmit
                            sx={{ ml: 1, mr: 0 }}
                            loading={updating}
                        />
                    </Box>
                </form>
            </CModal>
        </>
    );
};

export default EditCredentialSecret;
