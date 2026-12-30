import { useState } from "react";
import { router } from "@inertiajs/react";
import { Alert, Box, Typography } from "@mui/material";
import DeleteIcon from "@mui/icons-material/Delete";
import { CButton, CButtonClose, CIconButton, CModal } from "@/Components";

const DeleteCredential = ({
    credential,
    canDelete,
    onDelete,
    open: controlledOpen,
    onOpenChange,
    renderTrigger = true,
}) => {
    const [internalOpen, setInternalOpen] = useState(false);
    const open = controlledOpen ?? internalOpen;
    const [deleting, setDeleting] = useState(false);
    const [error, setError] = useState("");

    const handleClose = () => {
        if (!deleting) {
            if (onOpenChange) onOpenChange(false);
            else setInternalOpen(false);
            setError("");
        }
    };

    const handleOpen = () => {
        if (canDelete) {
            if (onOpenChange) onOpenChange(true);
            else setInternalOpen(true);
        }
    };

    const handleDelete = () => {
        if (!canDelete || deleting) return;

        router.delete(`/credentials/${credential.id}`, {
            preserveScroll: true,
            onBefore: () => {
                setDeleting(true);
                setError("");
            },
            onSuccess: (page) => {
                if (page.props.flash?.success) {
                    if (onOpenChange) onOpenChange(false);
                    else setInternalOpen(false);
                    onDelete?.();
                } else {
                    setError(
                        page.props.flash?.error || "Unable to delete this credential.",
                    );
                }
            },
            onError: (errors) =>
                setError(Object.values(errors)[0] || "Unable to delete this credential."),
            onCancel: () => setError("The delete request was cancelled."),
            onFinish: () => setDeleting(false),
        });
    };

    return (
        <>
            {renderTrigger && (
                <CIconButton
                    icon="DeleteIcon"
                    color="error"
                    size="small"
                    tooltip={canDelete ? "Delete credential" : "You can't delete this credential"}
                    aria-label="Delete credential"
                    disabled={!canDelete}
                    sx={{ m: 0 }}
                    onClick={handleOpen}
                />
            )}
            <CModal
                title="Delete credential"
                titleIcon="DeleteIcon"
                width={450}
                open={open}
                onClose={handleClose}
            >
                <Typography>
                    Delete <strong>{credential.name}</strong>? This will also
                    remove access for everyone it is shared with.
                </Typography>
                {error && (
                    <Alert severity="error" sx={{ mt: 2 }}>
                        {error}
                    </Alert>
                )}
                <Box sx={{ display: "flex", justifyContent: "flex-end", mt: 2 }}>
                    <CButtonClose disabled={deleting} onClick={handleClose}>
                        Cancel
                    </CButtonClose>
                    <CButton
                        type="button"
                        color="error"
                        startIcon={<DeleteIcon />}
                        loading={deleting}
                        onClick={handleDelete}
                        sx={{
                            ml: 1,
                            mr: 0,
                            background: (theme) => theme.palette.gradients.error,
                            boxShadow: (theme) => theme.palette.shadows.errorButton,
                            transition: "all 0.2s ease",
                            "&:hover": {
                                background: (theme) => theme.palette.gradients.errorHover,
                                transform: "translateY(-2px)",
                                boxShadow: (theme) => theme.palette.shadows.errorButtonHover,
                            },
                            "&:active": {
                                transform: "translateY(0)",
                                boxShadow: (theme) => theme.palette.shadows.errorButtonActive,
                            },
                            "&.Mui-disabled": {
                                background: (theme) => theme.palette.action.disabledBackground,
                                boxShadow: "none",
                            },
                            "& .MuiButton-startIcon": {
                                transition: "transform 0.2s ease",
                            },
                            "&:hover .MuiButton-startIcon": {
                                transform: "scale(1.15) rotate(-5deg)",
                            },
                        }}
                    >
                        Delete
                    </CButton>
                </Box>
            </CModal>
        </>
    );
};

export default DeleteCredential;
