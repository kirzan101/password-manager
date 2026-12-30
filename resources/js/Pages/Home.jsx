import { useCallback, useEffect, useRef, useState } from "react";
import { Head, Link, usePage } from "@inertiajs/react";
import {
    Alert,
    Box,
    Button,
    Grid,
    Skeleton,
    Stack,
    Typography,
} from "@mui/material";
import ArrowForwardRoundedIcon from "@mui/icons-material/ArrowForwardRounded";
import AutoAwesomeRoundedIcon from "@mui/icons-material/AutoAwesomeRounded";
import StarRoundedIcon from "@mui/icons-material/StarRounded";
import StarOutlineRoundedIcon from "@mui/icons-material/StarOutlineRounded";
import { CBox } from "@/Components";
import CredentialCard from "@/Components/Pages/Credential/Cards/CredentialCard";
import GlobalSnackbar from "@/Components/Utilities/GlobalSnackbar";
import useCredentialCopy from "@/Composables/useCredentialCopy";
import axios from "@/Utilities/axios";

const Home = () => {
    const { auth } = usePage().props;
    const user = auth?.user;
    const name = user?.first_name?.trim() || user?.name?.trim() || user?.username || "there";
    const [favorites, setFavorites] = useState([]);
    const [total, setTotal] = useState(0);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState(false);
    const [retry, setRetry] = useState(0);
    const snackbarRef = useRef(null);
    const showNotification = useCallback((message, severity = "success") => {
        snackbarRef.current?.show(message, severity);
    }, []);
    const { copyToClipboard, copySecret, copyingSecretId } = useCredentialCopy(showNotification);

    useEffect(() => {
        const controller = new AbortController();
        setLoading(true);
        setError(false);

        axios.get("credentials/accessible", {
            params: { is_favorite: 1, per_page: 3, sort_by: "id", sort: "desc" },
            signal: controller.signal,
        }).then(({ data }) => {
            if (!Array.isArray(data.data) || !Number.isInteger(data.total)) {
                throw new Error("Invalid favorites response.");
            }
            setFavorites(data.data.slice(0, 3));
            setTotal(data.total);
        }).catch(() => {
            if (!controller.signal.aborted) {
                console.error("Unable to load favorite credentials.");
                setError(true);
            }
        }).finally(() => {
            if (!controller.signal.aborted) {
                setLoading(false);
            }
        });

        return () => controller.abort();
    }, [retry]);

    return (
        <CBox>
            <Head title="Dashboard" />
            <Box sx={{ maxWidth: 1200, mx: "auto", pb: 5 }}>
                <Box
                    component="section"
                    aria-labelledby="dashboard-welcome"
                    sx={{
                        position: "relative",
                        overflow: "hidden",
                        borderRadius: 4,
                        p: { xs: 3, sm: 4, md: 5 },
                        color: "#fff",
                        background: "linear-gradient(120deg, #13294b 0%, #1b3d68 65%, #315c83 100%)",
                        boxShadow: "0 16px 36px rgba(19, 41, 75, 0.18)",
                        "&::after": {
                            content: '""',
                            position: "absolute",
                            width: 280,
                            height: 280,
                            border: "1px solid rgba(255,255,255,0.12)",
                            borderRadius: "50%",
                            right: -65,
                            top: -125,
                            boxShadow: "0 0 0 42px rgba(255,255,255,0.035), 0 0 0 84px rgba(255,255,255,0.025)",
                            pointerEvents: "none",
                        },
                    }}
                >
                    <Stack
                        direction={{ xs: "column", sm: "row" }}
                        spacing={3}
                        sx={{ position: "relative", zIndex: 1, justifyContent: "space-between", alignItems: { xs: "flex-start", sm: "center" } }}
                    >
                        <Box>
                            <Stack direction="row" spacing={1} sx={{ alignItems: "center", mb: 1.5, color: "#f6d47c" }}>
                                <AutoAwesomeRoundedIcon sx={{ fontSize: 17 }} />
                                <Typography variant="overline" sx={{ fontWeight: 800, letterSpacing: "0.12em" }}>
                                    Your dashboard
                                </Typography>
                            </Stack>
                            <Typography id="dashboard-welcome" component="h1" variant="h3" sx={{ fontSize: { xs: "2rem", md: "2.7rem" }, fontWeight: 800, letterSpacing: "-0.03em", overflowWrap: "anywhere" }}>
                                Welcome back, {name}.
                            </Typography>
                            <Typography sx={{ mt: 1.5, color: "rgba(255,255,255,0.78)", maxWidth: 460 }}>
                                Your most important credentials, right where you need them.
                            </Typography>
                        </Box>
                        <Box sx={{ minWidth: 150, p: 2, borderRadius: 3, border: "1px solid rgba(255,255,255,0.18)", backgroundColor: "rgba(255,255,255,0.08)", backdropFilter: "blur(8px)" }}>
                            <Stack direction="row" spacing={1} sx={{ alignItems: "center", color: "#f6d47c", mb: 0.5 }}>
                                <StarRoundedIcon fontSize="small" />
                                <Typography variant="overline" sx={{ fontWeight: 800, letterSpacing: "0.08em" }}>
                                    Your collection
                                </Typography>
                            </Stack>
                            {loading ? (
                                <Skeleton variant="text" width={90} sx={{ bgcolor: "rgba(255,255,255,0.2)", fontSize: "1.5rem" }} />
                            ) : (
                                <Typography sx={{ fontWeight: 700 }}>
                                    {error ? "Unavailable" : `${total} ${total === 1 ? "favorite" : "favorites"}`}
                                </Typography>
                            )}
                        </Box>
                    </Stack>
                </Box>

                <Box component="section" aria-labelledby="favorites-heading" sx={{ mt: { xs: 4, md: 5 } }}>
                    <Stack direction={{ xs: "column", sm: "row" }} spacing={2} sx={{ alignItems: { xs: "flex-start", sm: "center" }, justifyContent: "space-between", mb: 2.5 }}>
                        <Box>
                            <Stack direction="row" spacing={1} sx={{ alignItems: "center" }}>
                                <StarRoundedIcon sx={{ color: "secondary.main" }} />
                                <Typography id="favorites-heading" component="h2" variant="h5" sx={{ fontWeight: 800, letterSpacing: "-0.02em" }}>
                                    Favorite credentials
                                </Typography>
                            </Stack>
                            <Typography variant="body2" color="text.secondary" sx={{ mt: 0.5 }}>
                                A quick look at the credentials you have starred.
                            </Typography>
                        </Box>
                        <Button component={Link} href="/credentials" endIcon={<ArrowForwardRoundedIcon />} sx={{ fontWeight: 700 }}>
                            View all credentials
                        </Button>
                    </Stack>

                    {loading ? (
                        <Grid container spacing={2}>
                            {[0, 1, 2].map((item) => (
                                <Grid key={item} size={{ xs: 12, md: 4 }}>
                                    <Skeleton variant="rounded" height={165} sx={{ borderRadius: 3 }} />
                                </Grid>
                            ))}
                        </Grid>
                    ) : error ? (
                        <Alert severity="error" action={<Button color="inherit" size="small" onClick={() => setRetry((value) => value + 1)}>Retry</Button>}>
                            Unable to load your favorites. Please try again.
                        </Alert>
                    ) : favorites.length === 0 ? (
                        <Box sx={{ textAlign: "center", p: { xs: 3, sm: 5 }, border: "1px dashed", borderColor: "divider", borderRadius: 4, bgcolor: "background.paper" }}>
                            <StarOutlineRoundedIcon sx={{ fontSize: 38, color: "secondary.main" }} />
                            <Typography variant="h6" sx={{ mt: 1, fontWeight: 700 }}>Start your collection</Typography>
                            <Typography variant="body2" color="text.secondary" sx={{ mt: 0.5, mb: 2 }}>
                                Star a credential to keep it close at hand.
                            </Typography>
                            <Button component={Link} href="/credentials" variant="contained" endIcon={<ArrowForwardRoundedIcon />}>
                                Explore credentials
                            </Button>
                        </Box>
                    ) : (
                        <Grid container spacing={2}>
                            {favorites.map((credential) => (
                                <Grid key={credential.id} size={{ xs: 12, md: 4 }}>
                                    <CredentialCard
                                        credential={credential}
                                        showActions={false}
                                        onCopy={copyToClipboard}
                                        onCopySecret={copySecret}
                                        copying={copyingSecretId === credential.id}
                                        copyDisabled={copyingSecretId !== null}
                                    />
                                </Grid>
                            ))}
                        </Grid>
                    )}
                </Box>
            </Box>
            <GlobalSnackbar ref={snackbarRef} />
        </CBox>
    );
};

export default Home;
