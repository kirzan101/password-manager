import {
    Box,
    Card,
    CardContent,
    Chip,
    Divider,
    IconButton,
    ListItemIcon,
    ListItemText,
    Menu,
    MenuItem,
    Stack,
    Tooltip,
    Typography,
} from "@mui/material";
import KeyIcon from "@mui/icons-material/Key";
import ContentCopyIcon from "@mui/icons-material/ContentCopy";
import MoreVertIcon from "@mui/icons-material/MoreVert";
import EditOutlinedIcon from "@mui/icons-material/EditOutlined";
import VpnKeyIcon from "@mui/icons-material/VpnKey";
import DeleteIcon from "@mui/icons-material/Delete";
import StarIcon from "@mui/icons-material/Star";
import StarBorderIcon from "@mui/icons-material/StarBorder";
import { useState } from "react";
import { router, usePage } from "@inertiajs/react";
import CButton from "@/Components/Customs/Buttons/CButton";
import { CATEGORY_ICONS } from "../categoryIcons";
import EditCredential from "../Actions/EditCredential";
import EditCredentialSecret from "../Actions/EditCredentialSecret";
import DeleteCredential from "../Actions/DeleteCredential";
import ShareCredential from "../Share/ShareCredential";
import AccessLevelBadge from "./Components/AccessLevelBadge";
import {
    canManageCredentialAccess,
    isCredentialOwner,
} from "../Share/accessPermissions";
import { formatLabel, propertiesToFields } from "../categoryDefaults";

const CredentialCard = ({
    credential,
    onCopy,
    onCopySecret,
    copying,
    copyDisabled,
    can = [],
    errors,
    onSuccess,
    onNotification,
    showActions = true,
    environments = [],
}) => {
    const [menuAnchor, setMenuAnchor] = useState(null);
    const [editOpen, setEditOpen] = useState(false);
    const [secretOpen, setSecretOpen] = useState(false);
    const [deleteOpen, setDeleteOpen] = useState(false);
    const [favoritePending, setFavoritePending] = useState(false);

    const Icon = CATEGORY_ICONS[credential.category] || KeyIcon;
    const environment = String(credential.environment || "").toLowerCase();
    const environmentStyle =
        environment === "live"
            ? {
                  backgroundColor: "secondary.main",
                  color: "secondary.contrastText",
                  borderColor: "secondary.main",
              }
            : environment === "uat"
              ? {
                    backgroundColor: "accent.main",
                    color: "accent.contrastText",
                    borderColor: "accent.main",
                }
              : {
                    backgroundColor: "primary.main",
                    color: "primary.contrastText",
                    borderColor: "primary.main",
                };
    const fields = propertiesToFields(credential.properties);
    const data = Object.fromEntries(fields.map((f) => [f.key, f.value]));
    const pinned = fields.filter((f) => f.shown).map((f) => f.key);
    // fall back to every field when none are pinned
    const showed = pinned.length > 0 ? pinned : fields.map((f) => f.key);
    const usernameValue = String(credential.username || "").trim();
    const ipValue = String(data.ip || "").trim();
    const sshAccessLogin =
        String(credential.category || "").toLowerCase() === "server" &&
        usernameValue &&
        ipValue
            ? `ssh ${usernameValue}@${ipValue}`
            : null;
    const propertyRows = [
        ...(usernameValue
            ? [{ key: "username", value: usernameValue }]
            : []),
        ...showed
            .filter((key) => key !== "username")
            .map((key) => ({ key, value: data[key] })),
        ...(sshAccessLogin
            ? [{ key: "ssh_access_login", value: sshAccessLogin }]
            : []),
    ];

    const { auth } = usePage().props;
    const canManageAccess = canManageCredentialAccess(
        credential,
        auth?.user,
        can,
    );
    const canDelete = Boolean(
        auth?.user?.isAdmin ||
        isCredentialOwner(credential, auth?.user) ||
        (canManageAccess && can?.includes("delete-credentials")),
    );
    const canShare = Boolean(
        auth?.user?.isAdmin ||
        isCredentialOwner(credential, auth?.user) ||
        (canManageAccess && can?.includes("share-credentials")),
    );

    const accessVisitOptions = (
        { onSuccess: onCompleted, onError, onFinish },
        action,
    ) => ({
        preserveScroll: true,
        onSuccess: async (page) => {
            if (page.props.flash?.success) {
                await onSuccess?.();
                onCompleted?.();
            } else {
                onError(page.props.flash?.error || `Unable to ${action}.`);
            }
        },
        onError: (errors) => {
            onError(Object.values(errors)[0] || `Unable to ${action}.`);
        },
        onCancel: () => onError(`Request to ${action} was cancelled.`),
        onFinish,
    });

    const onShare = (data, callbacks) => {
        router.post(
            "/credentials/share",
            data,
            accessVisitOptions(callbacks, "share this credential"),
        );
    };

    const onChangeLevel = (access, accessLevel, callbacks) => {
        router.put(
            `/credentials/update-access/${access.id}`,
            {
                access_level: accessLevel,
                old_properties: { access_level: access.access_level },
            },
            accessVisitOptions(callbacks, "update access"),
        );
    };

    const onRevoke = (access, callbacks) => {
        router.delete(
            `/credentials/revoke-access/${access.id}`,
            accessVisitOptions(callbacks, "revoke access"),
        );
    };

    const toggleFavorite = () => {
        setFavoritePending(true);
        router.put(
            `/credentials/set-favorite/${credential.id}`,
            { is_favorite: !credential.is_favorite },
            {
                preserveScroll: true,
                onSuccess: async (page) => {
                    if (page.props.flash?.success) {
                        await onSuccess?.();
                    } else {
                        onNotification(page.props.flash?.error || "Unable to update favorite.", "error");
                    }
                },
                onError: (errors) =>
                    onNotification(Object.values(errors)[0] || "Unable to update favorite.", "error"),
                onCancel: () => onNotification("Favorite update was cancelled.", "error"),
                onFinish: () => setFavoritePending(false),
            },
        );
    };

    return (
        <Card
            elevation={0}
            sx={{
                height: "100%",
                border: "1px solid",
                borderColor: "divider",
                borderRadius: 4,
                backgroundColor: "background.paper",
                overflow: "hidden",
                transition: "all 0.2s ease",
                "&:hover": {
                    borderColor: "primary.main",
                    boxShadow: (theme) =>
                        `0 8px 30px ${theme.palette.primary.main}14`,
                    transform: "translateY(-2px)",
                },
            }}
        >
            <CardContent sx={{ p: 0 }}>
                <Box
                    sx={{
                        px: 2.5,
                        py: 2,
                        display: "flex",
                        alignItems: "center",
                        justifyContent: "space-between",
                        gap: 2,
                        backgroundColor: "action.hover",
                    }}
                >
                    <Stack
                        direction="row"
                        spacing={1.5}
                        sx={{ minWidth: 0, alignItems: "center" }}
                    >
                        <Box
                            sx={{
                                width: 40,
                                height: 40,
                                flexShrink: 0,
                                display: "grid",
                                placeItems: "center",
                                borderRadius: 2,
                                color: "primaryAlt1.main",
                            }}
                        >
                            <Icon />
                        </Box>
                        <Box sx={{ minWidth: 0 }}>
                            <Typography
                                variant="subtitle1"
                                fontWeight={700}
                                noWrap
                                title={credential.name}
                            >
                                {credential.name}
                            </Typography>
                            <Typography
                                variant="caption"
                                color="text.secondary"
                                noWrap
                            >
                                {credential.username}
                            </Typography>
                        </Box>
                    </Stack>

                    <Stack
                        direction="row"
                        spacing={0.5}
                        sx={{ alignItems: "center", flexShrink: 0 }}
                    >
                        <Chip
                            size="small"
                            label={credential.category || "uncategorized"}
                            sx={{
                                textTransform: "capitalize",
                                fontWeight: 600,
                            }}
                        />
                        {showActions && (
                            <>
                                <ShareCredential
                                    credential={credential}
                                    canShare={canShare}
                                    canManageAccess={canManageAccess}
                                    onShare={onShare}
                                    onChangeLevel={onChangeLevel}
                                    onRevoke={onRevoke}
                                />
                                <Tooltip title={credential.is_favorite ? "Remove from favorites" : "Add to favorites"}>
                                    <span>
                                        <IconButton
                                            size="small"
                                            aria-label={credential.is_favorite ? "Remove from favorites" : "Add to favorites"}
                                            aria-pressed={Boolean(credential.is_favorite)}
                                            disabled={favoritePending}
                                            onClick={toggleFavorite}
                                            color={credential.is_favorite ? "warning" : "default"}
                                        >
                                            {credential.is_favorite ? <StarIcon fontSize="small" /> : <StarBorderIcon fontSize="small" />}
                                        </IconButton>
                                    </span>
                                </Tooltip>
                                <Tooltip
                                    title={
                                        canManageAccess || canDelete
                                            ? "Credential actions"
                                            : "You can't manage this credential"
                                    }
                                >
                                    <span>
                                        <IconButton
                                            size="small"
                                            aria-label="Credential actions"
                                            disabled={!canManageAccess && !canDelete}
                                            onClick={(event) =>
                                                setMenuAnchor(event.currentTarget)
                                            }
                                        >
                                            <MoreVertIcon fontSize="small" />
                                        </IconButton>
                                    </span>
                                </Tooltip>
                                {(canManageAccess || canDelete) && (
                                    <Menu
                                        anchorEl={menuAnchor}
                                        open={Boolean(menuAnchor)}
                                        onClose={() => setMenuAnchor(null)}
                                        anchorOrigin={{
                                            vertical: "bottom",
                                            horizontal: "right",
                                        }}
                                        transformOrigin={{
                                            vertical: "top",
                                            horizontal: "right",
                                        }}
                                    >
                                        <MenuItem
                                            disabled={
                                                !can.includes("update-credentials") ||
                                                !canManageAccess
                                            }
                                            onClick={() => {
                                                setMenuAnchor(null);
                                                setEditOpen(true);
                                            }}
                                        >
                                            <ListItemIcon>
                                                <EditOutlinedIcon fontSize="small" />
                                            </ListItemIcon>
                                            <ListItemText>Edit credential</ListItemText>
                                        </MenuItem>
                                        <MenuItem
                                            disabled={
                                                !can.includes("update-credentials") ||
                                                !canManageAccess
                                            }
                                            onClick={() => {
                                                setMenuAnchor(null);
                                                setSecretOpen(true);
                                            }}
                                        >
                                            <ListItemIcon>
                                                <VpnKeyIcon fontSize="small" />
                                            </ListItemIcon>
                                            <ListItemText>Edit secret</ListItemText>
                                        </MenuItem>
                                        <MenuItem
                                            disabled={!canDelete}
                                            onClick={() => {
                                                setMenuAnchor(null);
                                                setDeleteOpen(true);
                                            }}
                                            sx={{ color: "error.main" }}
                                        >
                                            <ListItemIcon sx={{ color: "inherit" }}>
                                                <DeleteIcon fontSize="small" />
                                            </ListItemIcon>
                                            <ListItemText>
                                                Delete credential
                                            </ListItemText>
                                        </MenuItem>
                                    </Menu>
                                )}

                                <EditCredential
                                    open={editOpen}
                                    onOpenChange={setEditOpen}
                                    renderTrigger={false}
                                    canManageAccess={canManageAccess}
                                    credential={credential}
                                    can={can}
                                    errors={errors}
                                    onSuccess={onSuccess}
                                    environments={environments}
                                />
                                <EditCredentialSecret
                                    open={secretOpen}
                                    onOpenChange={setSecretOpen}
                                    renderTrigger={false}
                                    credential={credential}
                                    can={can}
                                    canManageAccess={canManageAccess}
                                    errors={errors}
                                    onSuccess={onSuccess}
                                />
                                <DeleteCredential
                                    open={deleteOpen}
                                    onOpenChange={setDeleteOpen}
                                    renderTrigger={false}
                                    credential={credential}
                                    canDelete={canDelete}
                                    onDelete={onSuccess}
                                />
                            </>
                        )}
                    </Stack>
                </Box>

                <Divider />

                <Stack spacing={0}>
                    {environment && (
                        <Chip
                            size="small"
                            label={environment}
                            variant="filled"
                            sx={{
                                textTransform: "capitalize",
                                fontWeight: 700,
                                height: 28,
                                minWidth: 82,
                                border: "1px solid",
                                borderRadius: 1,
                                letterSpacing: "0.04em",
                                boxShadow: (theme) =>
                                    `0 4px 12px ${
                                        theme.palette.mode === "dark"
                                            ? "rgba(0,0,0,0.35)"
                                            : "rgba(19,41,75,0.12)"
                                    }`,
                                ...environmentStyle,
                                "& .MuiChip-label": {
                                    px: 1.25,
                                },
                            }}
                        />
                    )}
                    {propertyRows.length > 0 ? (
                        propertyRows.map(({ key, value }) => (
                            <Box
                                key={key}
                                sx={{
                                    px: 2.5,
                                    py: 1.25,
                                    display: "flex",
                                    justifyContent: "space-between",
                                    alignItems: "center",
                                    gap: 2,
                                    "&:hover": {
                                        backgroundColor: "action.hover",
                                    },
                                }}
                            >
                                <Typography
                                    variant="button"
                                    color="text.secondary"
                                >
                                    {formatLabel(key)}
                                </Typography>
                                <Stack
                                    direction="row"
                                    spacing={0.5}
                                    sx={{ alignItems: "center", minWidth: 0 }}
                                >
                                    <Typography
                                        variant="body2"
                                        fontWeight={600}
                                        noWrap
                                    >
                                        {String(value || "—")}
                                    </Typography>
                                    {value && (
                                        <Tooltip title="Copy">
                                            <IconButton
                                                size="small"
                                                aria-label={`Copy ${formatLabel(key)}`}
                                                onClick={() =>
                                                    onCopy(
                                                        String(value),
                                                        formatLabel(key),
                                                    )
                                                }
                                            >
                                                <ContentCopyIcon fontSize="inherit" />
                                            </IconButton>
                                        </Tooltip>
                                    )}
                                </Stack>
                            </Box>
                        ))
                    ) : (
                        <Box sx={{ px: 2.5, py: 3, textAlign: "center" }}>
                            <Typography variant="body2" color="text.secondary">
                                No details
                            </Typography>
                        </Box>
                    )}
                </Stack>

                <Divider />

                <Box
                    sx={{
                        px: 2.5,
                        py: 1.5,
                        display: "flex",
                        alignItems: "center",
                        flexWrap: "wrap",
                        gap: 1,
                    }}
                >
                    {credential.current_user_access_level && (
                        <AccessLevelBadge
                            accessLevel={credential.current_user_access_level}
                        />
                    )}
                    <CButton
                        type="button"
                        size="small"
                        startIcon={<KeyIcon />}
                        loading={copying}
                        disabled={copyDisabled}
                        onClick={() => onCopySecret(credential.id)}
                        sx={{
                            m: 0,
                            ml: "auto",
                            borderRadius: 3,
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
                            "&.Mui-disabled": {
                                background: (theme) =>
                                    theme.palette.action.disabledBackground,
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
                        Copy secret
                    </CButton>
                </Box>
            </CardContent>
        </Card>
    );
};

export default CredentialCard;
