import {
    CModal,
    CButton,
    CButtonEdit,
    CButtonClose,
    CButtonSubmit,
    CIconButton,
} from "@/Components";
import Box from "@mui/material/Box";
import Typography from "@mui/material/Typography";
import { useEffect, useState } from "react";
import { router, usePage } from "@inertiajs/react";

const ResetPassword = ({ user, flash, errors, can, onSuccess, sx }) => {
    const [open, setOpen] = useState(false);
    const [btnDisabled, setBtnDisabled] = useState(false);
    const isAdmin = usePage().props.auth?.user?.isAdmin;

    const toggleModal = () => {
        setOpen(!open);
    };

    const handleSubmit = (event) => {
        event.preventDefault();

        // submission here
        router.post(
            `/reset-password/${user.user_id}`,
            {
                _method: "PUT",
                forceFormData: true,
            },
            {
                onSuccess: ({ props }) => {
                    toggleModal();

                    // call onSuccess callback if provided
                    onSuccess?.();
                },
                onError: () => {
                    // emits("notification", "Some fields has an error.", "error");
                    // add snackbar here
                },
                onBefore: () => {
                    setBtnDisabled(true);
                },
                onFinish: () => {
                    setBtnDisabled(false);
                },
            },
        );
    };

    // check if user has permission to update user
    const canResetPassword = can.includes("reset-users");

    return (
        <>
            <CIconButton
                icon="RotateLeftIcon"
                color="iconColor"
                tooltip="Reset Password"
                sx={sx}
                onClick={toggleModal}
                disabled={!canResetPassword || (user.is_admin && !isAdmin)}
            />

            <CModal
                title="Reset Password"
                titleIcon="RotateLeftIcon"
                width={450}
                open={open}
                onClose={toggleModal}
            >
                <form onSubmit={handleSubmit}>
                    <Typography gutterBottom>
                        Send a one-time password setup link to <b>{user.name}</b>?
                        Their current password and sessions will no longer work.
                    </Typography>

                    <Box
                        sx={{
                            display: "flex",
                            justifyContent: "flex-end",
                            mt: 2,
                        }}
                    >
                        <CButtonClose
                            onClick={toggleModal}
                            disabled={btnDisabled}
                        />
                        <CButtonSubmit
                            startIcon="RotateLeftIcon"
                            children="Reset"
                            sx={{ ml: 1, mr: 0 }}
                            loading={btnDisabled}
                        />
                    </Box>
                </form>
            </CModal>
        </>
    );
};

export default ResetPassword;
