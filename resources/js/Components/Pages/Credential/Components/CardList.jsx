import { useState, useCallback, useEffect } from "react";
import axios from "@/Utilities/axios";
import {
    Alert,
    Box,
    Card,
    CardActionArea,
    CardContent,
    Chip,
    Grid,
    Snackbar,
    Stack,
    Typography,
} from "@mui/material";
import { CButton } from "@/Components";
import ArrowBackRoundedIcon from "@mui/icons-material/ArrowBackRounded";
import FolderRoundedIcon from "@mui/icons-material/FolderRounded";
import ArrowForwardRoundedIcon from "@mui/icons-material/ArrowForwardRounded";
import EmptyResult from "@/Components/Utilities/EmptyResult";
import CredentialCard from "../Cards/CredentialCard";

const CardList = ({
    flash,
    errors,
    can,
    queryParams = {},
    initialPageSize = 10,
    onSuccess,
    listing = "individual",
    environments = [],
}) => {
    const [rows, setRows] = useState([]);
    const [loading, setLoading] = useState(false);
    const [rowCount, setRowCount] = useState(0);
    const [sortModel, setSortModel] = useState([{ field: "id", sort: "desc" }]);
    const [notification, setNotification] = useState(null);
    const [notificationKey, setNotificationKey] = useState(0);
    const [selectedGroup, setSelectedGroup] = useState(null);

    const showNotification = useCallback((message, severity = "success") => {
        setNotification({ message, severity });
        setNotificationKey((key) => key + 1);
    }, []);

    const [paginationModel, setPaginationModel] = useState({
        page: 0,
        pageSize: initialPageSize,
    });

    const fetchData = useCallback(async () => {
        setLoading(true);

        try {
            const response = await axios.get(listing === "group" ? "credentials/grouped" : "credentials/accessible", {
                params: {
                    page: paginationModel.page + 1,
                    per_page: paginationModel.pageSize,
                    sort_by: sortModel[0]?.field,
                    sort: sortModel[0]?.sort,
                    ...queryParams,
                },
            });

            setRows(response.data.data || []);
            setRowCount(response.data.total || 0);
        } catch (error) {
            console.error("Credential list fetch error:", error);

            showNotification("Unable to load credentials. Please try again.", "error");
        } finally {
            setLoading(false);
        }
    }, [
        paginationModel.page,
        paginationModel.pageSize,
        JSON.stringify(sortModel),
        JSON.stringify(queryParams),
        showNotification,
        listing,
    ]);

    useEffect(() => {
        fetchData();
    }, [fetchData]);

    useEffect(() => {
        setSelectedGroup(null);
    }, [listing, JSON.stringify(queryParams)]);

    /**
     * Copy a regular field directly to the clipboard.
     */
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

    /**
     * Fetch the actual secret only when the user clicks Copy.
     * The Laravel endpoint must authorize access before returning it.
     */
    const [copyingSecretId, setCopyingSecretId] = useState(null);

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

    const selected = selectedGroup === null
        ? null
        : rows.find((group) => group.group === selectedGroup.value);
    const credentials = listing === "group" ? (selected?.credentials ?? []) : rows;

    return (
        <>
            {listing === "group" && selectedGroup !== null && (
                <Stack spacing={1.5} sx={{ mb: 3 }}>
                    <CButton
                        startIcon={<ArrowBackRoundedIcon />}
                        onClick={() => setSelectedGroup(null)}
                        sx={{
                            alignSelf: "flex-start",
                            borderRadius: 3,
                            px: 2,
                            fontWeight: 700,
                            background: (theme) =>
                                theme.palette.gradients.primary,
                            boxShadow: (theme) =>
                                theme.palette.shadows.primaryButton,
                            transition: "all 0.2s ease",
                            "&:hover": {
                                background: (theme) =>
                                    theme.palette.gradients.primaryHover,
                                transform: "translateY(-2px)",
                                boxShadow: (theme) =>
                                    theme.palette.shadows.primaryButtonHover,
                            },
                            "&:active": {
                                transform: "translateY(0)",
                                boxShadow: (theme) =>
                                    theme.palette.shadows.primaryButtonActive,
                            },
                            "& .MuiButton-startIcon": {
                                transition: "transform 0.2s ease",
                            },
                            "&:hover .MuiButton-startIcon": {
                                transform: "scale(1.15) rotate(-5deg)",
                            },
                        }}
                    >
                        Back to groups
                    </CButton>
                    <Stack
                        direction="row"
                        spacing={1.5}
                        sx={{ alignItems: "center" }}
                    >
                        <Box
                            sx={{
                                width: 48,
                                height: 48,
                                display: "grid",
                                placeItems: "center",
                                borderRadius: 3,
                                color: "primary.contrastText",
                                background: (theme) =>
                                    theme.palette.gradients.primary,
                                boxShadow: (theme) =>
                                    theme.palette.shadows.primaryButton,
                            }}
                        >
                            <FolderRoundedIcon />
                        </Box>
                        <Box>
                            <Typography variant="caption" color="text.secondary">
                                Credential group
                            </Typography>
                            <Typography variant="h5" fontWeight={800}>
                                {selected?.group ?? "Ungrouped"}
                            </Typography>
                        </Box>
                    </Stack>
                </Stack>
            )}
            {!loading && (listing === "group" && selectedGroup === null ? rows.length === 0 : credentials.length === 0) ? (
                <EmptyResult />
            ) : listing === "group" && selectedGroup === null ? (
                <Grid container spacing={2}>
                    {rows.map((group) => (
                        <Grid key={JSON.stringify([group.group])} size={{ xs: 12, sm: 6, lg: 4 }}>
                            <Card
                                variant="outlined"
                                sx={{
                                    height: "100%",
                                    borderRadius: 4,
                                    overflow: "hidden",
                                    transition: "all 0.2s ease",
                                    "&:hover": {
                                        borderColor: "primary.main",
                                        boxShadow: (theme) =>
                                            `0 10px 32px ${theme.palette.primary.main}18`,
                                        transform: "translateY(-3px)",
                                    },
                                }}
                            >
                                <CardActionArea
                                    onClick={() => setSelectedGroup({ value: group.group })}
                                    sx={{ height: "100%" }}
                                    aria-label={`Open ${group.group ?? "Ungrouped"} credential group`}
                                >
                                    <CardContent sx={{ p: 0 }}>
                                        <Box
                                            sx={{
                                                px: 2.5,
                                                py: 2.25,
                                                display: "flex",
                                                alignItems: "center",
                                                gap: 2,
                                                background: (theme) =>
                                                    `linear-gradient(135deg, ${theme.palette.action.hover} 0%, ${theme.palette.background.paper} 100%)`,
                                            }}
                                        >
                                            <Box
                                                sx={{
                                                    width: 56,
                                                    height: 56,
                                                    flexShrink: 0,
                                                    display: "grid",
                                                    placeItems: "center",
                                                    borderRadius: 3,
                                                    color: "primary.contrastText",
                                                    background: (theme) =>
                                                        theme.palette.gradients.primary,
                                                    boxShadow: (theme) =>
                                                        theme.palette.shadows.primaryButton,
                                                }}
                                            >
                                                <FolderRoundedIcon sx={{ fontSize: 30 }} />
                                            </Box>
                                            <Box sx={{ minWidth: 0, flex: 1 }}>
                                                <Typography variant="h6" fontWeight={800} noWrap>
                                                    {group.group ?? "Ungrouped"}
                                                </Typography>
                                                <Chip
                                                    size="small"
                                                    label={`${group.credentials.length} credential${group.credentials.length === 1 ? "" : "s"}`}
                                                    sx={{ mt: 0.75, fontWeight: 700 }}
                                                />
                                            </Box>
                                            <ArrowForwardRoundedIcon
                                                sx={{
                                                    flexShrink: 0,
                                                    color: "primary.main",
                                                    transition: "transform 0.2s ease",
                                                    ".MuiCardActionArea-root:hover &": {
                                                        transform: "translateX(4px)",
                                                    },
                                                }}
                                            />
                                        </Box>
                                    </CardContent>
                                </CardActionArea>
                            </Card>
                        </Grid>
                    ))}
                </Grid>
            ) : (
                <Grid container spacing={2}>
                    {credentials.map((credential) => (
                        <Grid key={credential.id} size={{ xs: 12, sm: 6, lg: 4 }}>
                            <CredentialCard
                                credential={credential}
                                onCopy={copyToClipboard}
                                onCopySecret={copySecret}
                                copying={copyingSecretId === credential.id}
                                copyDisabled={copyingSecretId !== null}
                                can={can}
                                errors={errors}
                                environments={environments}
                                onSuccess={fetchData}
                                onNotification={showNotification}
                            />
                        </Grid>
                    ))}
                </Grid>
            )}
            <Snackbar
                key={notificationKey}
                open={notification !== null}
                autoHideDuration={3000}
                anchorOrigin={{ vertical: "bottom", horizontal: "center" }}
                onClose={(_, reason) => {
                    if (reason !== "clickaway") setNotification(null);
                }}
            >
                {notification && (
                    <Alert
                        severity={notification.severity}
                        variant="filled"
                        onClose={() => setNotification(null)}
                    >
                        {notification.message}
                    </Alert>
                )}
            </Snackbar>
        </>
    );
};

export default CardList;
