import { Box, Typography, alpha } from "@mui/material";
import AutoAwesomeRoundedIcon from "@mui/icons-material/AutoAwesomeRounded";
import LockRoundedIcon from "@mui/icons-material/LockRounded";
import ShieldRoundedIcon from "@mui/icons-material/ShieldRounded";
import { CAlertError, CButton, CPasswordField } from "@/Components";
import { Head, useForm } from "@inertiajs/react";
import EmptyLayout from "@/Layouts/EmptyLayout";

const ResetPassword = ({ token, email }) => {
    const { data, setData, post, processing, errors, reset } = useForm({
        token,
        email,
        password: "",
        password_confirmation: "",
    });

    const submit = (event) => {
        event.preventDefault();
        post("/reset-password", {
            onFinish: () => reset("password", "password_confirmation"),
        });
    };

    return (
        <Box
            sx={{
                minHeight: "100vh",
                display: "grid",
                placeItems: "center",
                p: { xs: 2, sm: 3 },
                background: (theme) =>
                    `radial-gradient(circle at 50% 0%, ${alpha(theme.palette.primary.main, 0.16)}, transparent 55%), ${theme.palette.background.default}`,
            }}
        >
            <Head title="Set password" />
            <Box
                sx={{
                    width: "100%",
                    maxWidth: 440,
                    boxSizing: "border-box",
                    p: { xs: 3, sm: 4 },
                    borderRadius: 4,
                    border: 1,
                    borderColor: "divider",
                    bgcolor: "background.paper",
                    boxShadow: (theme) =>
                        `0 20px 60px ${alpha(theme.palette.common.black, 0.12)}`,
                }}
            >
                <Box sx={{ textAlign: "center", mb: 3 }}>
                    <Box
                        sx={{
                            display: "inline-flex",
                            alignItems: "center",
                            gap: 0.75,
                            px: 1.5,
                            py: 0.75,
                            borderRadius: 10,
                            bgcolor: (theme) => alpha(theme.palette.primary.main, 0.1),
                            color: (theme) =>
                                theme.palette.mode === "dark" ? "#b7d2ff" : "primary.main",
                        }}
                    >
                        <AutoAwesomeRoundedIcon aria-hidden="true" sx={{ fontSize: 16 }} />
                        <Typography variant="overline" fontWeight={800} sx={{ lineHeight: 1 }}>
                            Security quest
                        </Typography>
                    </Box>
                    <Box
                        sx={{
                            display: "grid",
                            placeItems: "center",
                            width: 72,
                            height: 72,
                            mx: "auto",
                            my: 2.5,
                            borderRadius: 3,
                            color: "common.white",
                            background: "linear-gradient(135deg, #315c9b, #13294b)",
                            boxShadow: "0 8px 0 #0c1c34",
                            transform: "rotate(-5deg)",
                        }}
                    >
                        <ShieldRoundedIcon aria-hidden="true" sx={{ fontSize: 40 }} />
                    </Box>
                    <Typography component="h1" variant="h4" fontWeight={800} gutterBottom>
                        Set your password
                    </Typography>
                    <Typography color="text.secondary" sx={{ overflowWrap: "anywhere" }}>
                        Your next quest: secure the account for {email}.
                    </Typography>
                </Box>

                <Box component="form" onSubmit={submit}>
                    {(errors.email || errors.token) && (
                        <CAlertError>{errors.email || errors.token}</CAlertError>
                    )}
                    <CPasswordField
                        id="new-password"
                        label="New password"
                        value={data.password}
                        onChange={(event) => setData("password", event.target.value)}
                        error={!!errors.password}
                        helperText={errors.password}
                        autoComplete="new-password"
                        sx={{ mt: 2 }}
                    />
                    <CPasswordField
                        id="confirm-password"
                        label="Confirm password"
                        value={data.password_confirmation}
                        onChange={(event) => setData("password_confirmation", event.target.value)}
                        error={!!errors.password_confirmation}
                        helperText={errors.password_confirmation}
                        autoComplete="new-password"
                        sx={{ mt: 2 }}
                    />
                    <CButton
                        fullWidth
                        type="submit"
                        loading={processing}
                        startIcon={<LockRoundedIcon />}
                        sx={{
                            m: 0,
                            mt: 3,
                            py: 1.25,
                            borderRadius: 2,
                            fontWeight: 800,
                        }}
                    >
                        Set password
                    </CButton>
                </Box>
            </Box>
        </Box>
    );
};

ResetPassword.layout = (page) => <EmptyLayout>{page}</EmptyLayout>;

export default ResetPassword;
