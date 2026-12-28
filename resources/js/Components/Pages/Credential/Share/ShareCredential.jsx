import { useState } from "react";
import {
    Alert,
    Box,
    Button,
    Chip,
    IconButton,
    LinearProgress,
    MenuItem,
    Stack,
    TextField,
    Tooltip,
    Typography,
} from "@mui/material";
import ShareOutlinedIcon from "@mui/icons-material/ShareOutlined";
import GroupsIcon from "@mui/icons-material/Groups";
import PersonIcon from "@mui/icons-material/Person";
import DeleteOutlinedIcon from "@mui/icons-material/DeleteOutlined";
import { CModal, CButtonClose } from "@/Components";
import { ACCESS_LEVELS, getAccessLevel } from "./accessLevels";
import SearchProfile from "./Searches/SearchProfile";
import SearchUserGroup from "./Searches/SearchUserGroup";
import AvatarUpload from "@/Components/Utilities/AvatarUpload";
import { isCredentialOwner } from "./accessPermissions";
import { usePage } from "@inertiajs/react";

/**
 * Share dialog for a credential.
 *
 * Props:
 * - credential: { id, name, shared_profiles, shared_user_groups }
 * - canShare: boolean
 * - canManageAccess: boolean
 * - onShare({ credential_id, target_type: "profile"|"user_group",
 *             profile_id?, user_group_id?, access_level })
 * - onChangeLevel(access, access_level)
 * - onRevoke(access)
 */
const ShareCredential = ({
    credential,
    canShare = true,
    canManageAccess = false,
    onShare,
    onChangeLevel,
    onRevoke,
}) => {
    const [open, setOpen] = useState(false);
    const [targetType, setTargetType] = useState("user_group");
    const [targetId, setTargetId] = useState("");
    const [level, setLevel] = useState("viewer");
    const [error, setError] = useState("");
    const [sharing, setSharing] = useState(false);
    const [accessPending, setAccessPending] = useState(false);
    const [accessError, setAccessError] = useState("");
    const busy = sharing || accessPending;

    const page = usePage();
    const currentProfileId = page.props.auth?.user?.profile_id;
    const isOwner = isCredentialOwner(credential, page.props.auth?.user);

    const sharedTargets =
        targetType === "profile"
            ? (credential?.shared_profiles ?? [])
            : (credential?.shared_user_groups ?? []);
    const accesses = sharedTargets.map((target) => ({
        id: target.access_id,
        profile_id: targetType === "profile" ? target.id : null,
        user_group_id: targetType === "user_group" ? target.id : null,
        name: target.name,
        avatar: target.avatar,
        initials: target.initials,
        access_level: target.access_level,
    }));

    const handleClose = () => {
        if (busy) return;
        setOpen(false);
        setTargetId("");
        setLevel("viewer");
        setError("");
        setAccessError("");
    };

    const handleShare = () => {
        if (busy || !canShare) return;
        if (!targetId) {
            setError("Select who to share with");
            return;
        }

        setError("");
        setSharing(true);
        onShare(
            {
                credential_id: credential.id,
                target_type: targetType,
                profile_id: targetType === "profile" ? targetId : null,
                user_group_id: targetType === "user_group" ? targetId : null,
                access_level: level,
            },
            {
                onSuccess: () => setTargetId(""),
                onError: setError,
                onFinish: () => setSharing(false),
            },
        );
    };

    const handleAccessOperation = (operation, ...args) => {
        if (busy || !canManageAccess) return;
        setAccessError("");
        setAccessPending(true);
        operation(...args, {
            onError: setAccessError,
            onFinish: () => setAccessPending(false),
        });
    };

    const selected = getAccessLevel(level);

    return (
        <>
            <Tooltip
                title={canShare || canManageAccess ? "Share" : "You can't share this"}
            >
                <span>
                    <IconButton
                        size="small"
                        disabled={!canShare && !canManageAccess}
                        onClick={() => setOpen(true)}
                    >
                        <ShareOutlinedIcon fontSize="small" />
                    </IconButton>
                </span>
            </Tooltip>

            <CModal
                title={`Share ${credential?.name ?? ""}`}
                titleIcon="ShareIcon"
                width={560}
                open={open}
                onClose={handleClose}
            >
                {/* Level picker */}
                <Typography variant="subtitle2" fontWeight={700} sx={{ mb: 1 }}>
                    Choose access level
                </Typography>
                <Stack direction="row" spacing={1} sx={{ mb: 1 }}>
                    {ACCESS_LEVELS.map((l) => {
                        const Icon = l.icon;
                        const active = l.value === level;
                        return (
                            <Box
                                key={l.value}
                                onClick={() => {
                                    if (!busy && canShare) setLevel(l.value);
                                }}
                                sx={{
                                    flex: 1,
                                    p: 1.5,
                                    cursor: "pointer",
                                    textAlign: "center",
                                    borderRadius: 3,
                                    border: "2px solid",
                                    borderColor: active
                                        ? `${l.color}.main`
                                        : "divider",
                                    backgroundColor: active
                                        ? "action.hover"
                                        : "transparent",
                                    transition: "all 0.2s ease",
                                    "&:hover": {
                                        transform: "translateY(-2px)",
                                    },
                                }}
                            >
                                <Icon color={active ? l.color : "disabled"} />
                                <Typography variant="body2" fontWeight={700}>
                                    {l.label}
                                </Typography>
                            </Box>
                        );
                    })}
                </Stack>
                <Typography variant="caption" color="text.secondary">
                    {selected.description}
                </Typography>
                <LinearProgress
                    variant="determinate"
                    value={selected.power}
                    color={selected.color}
                    sx={{ mt: 0.5, mb: 2, height: 8, borderRadius: 4 }}
                />

                {/* Target picker */}
                <Stack direction="row" spacing={1} sx={{ mb: 1.5 }}>
                    <Chip
                        icon={<GroupsIcon />}
                        label="Group"
                        disabled={busy}
                        color={
                            targetType === "user_group" ? "primary" : "default"
                        }
                        onClick={() => {
                            setTargetType("user_group");
                            setTargetId("");
                        }}
                    />
                    <Chip
                        icon={<PersonIcon />}
                        label="Person"
                        disabled={busy}
                        color={targetType === "profile" ? "primary" : "default"}
                        onClick={() => {
                            setTargetType("profile");
                            setTargetId("");
                        }}
                    />
                </Stack>

                <Stack
                    direction="row"
                    spacing={1}
                    sx={{ alignItems: "flex-start" }}
                >
                    {targetType === "user_group" ? (
                        <SearchUserGroup
                            credentialId={credential?.id}
                            targetId={targetId}
                            setTargetId={setTargetId}
                            error={error}
                            setError={setError}
                            disabled={busy || !canShare}
                        />
                    ) : (
                        <SearchProfile
                            credentialId={credential?.id}
                            targetId={targetId}
                            setTargetId={setTargetId}
                            error={error}
                            setError={setError}
                            disabled={busy || !canShare}
                        />
                    )}
                    <Button
                        variant="contained"
                        onClick={handleShare}
                        loading={sharing}
                        disabled={busy || !canShare}
                    >
                        Share
                    </Button>
                </Stack>

                {/* Current access */}
                <Typography
                    variant="subtitle2"
                    fontWeight={700}
                    sx={{ mt: 3, mb: 1 }}
                >
                    Who has access ({accesses.length})
                </Typography>
                {accessError && (
                    <Alert severity="error" sx={{ mb: 1 }}>
                        {accessError}
                    </Alert>
                )}
                <Stack
                    spacing={1}
                    role="region"
                    aria-label="Who has access"
                    tabIndex={accesses.length > 0 ? 0 : undefined}
                    sx={{ maxHeight: "min(240px, 30vh)", overflowY: "auto" }}
                >
                    {accesses.length === 0 && (
                        <Typography
                            variant="body2"
                            color="text.secondary"
                            align="center"
                            sx={{ width: "100%" }}
                        >
                            {targetType === "profile"
                                ? "Not shared with any person yet."
                                : "Not shared with any group yet."}
                        </Typography>
                    )}
                    {accesses.map((a) => {
                        const l = getAccessLevel(a.access_level);
                        const isOwnerSelf =
                            isOwner &&
                            a.profile_id != null &&
                            String(a.profile_id) === String(currentProfileId);
                        return (
                            <Stack
                                key={a.id}
                                direction="row"
                                spacing={1.5}
                                sx={{
                                    p: 1,
                                    alignItems: "center",
                                    border: "1px solid",
                                    borderColor: "divider",
                                    borderRadius: 3,
                                }}
                            >
                                <AvatarUpload
                                    avatarUrl={a.avatar}
                                    initials={a.initials}
                                    fallbackIcon={
                                        a.user_group_id ? (
                                            <GroupsIcon fontSize="small" />
                                        ) : undefined
                                    }
                                    size={32}
                                    disabled
                                />
                                <Typography
                                    variant="body2"
                                    fontWeight={600}
                                    noWrap
                                    sx={{ flex: 1 }}
                                >
                                    {a.name}
                                </Typography>
                                <TextField
                                    select
                                    size="small"
                                    value={a.access_level}
                                    disabled={busy || !canManageAccess}
                                    onChange={(e) =>
                                        handleAccessOperation(
                                            onChangeLevel,
                                            a,
                                            e.target.value,
                                        )
                                    }
                                    sx={{ minWidth: 130 }}
                                    color={l?.color}
                                >
                                    {ACCESS_LEVELS.map((opt) => (
                                        <MenuItem
                                            key={opt.value}
                                            value={opt.value}
                                        >
                                            {opt.label}
                                        </MenuItem>
                                    ))}
                                </TextField>
                                <Tooltip
                                    title={
                                        isOwnerSelf
                                            ? "You cannot revoke your own owner access"
                                            : !canManageAccess
                                              ? "You can't revoke access"
                                            : "Revoke access"
                                    }
                                >
                                    <span>
                                        <IconButton
                                            size="small"
                                            color="error"
                                            disabled={
                                                busy || isOwnerSelf || !canManageAccess
                                            }
                                            onClick={() =>
                                                handleAccessOperation(onRevoke, a)
                                            }
                                        >
                                            <DeleteOutlinedIcon fontSize="small" />
                                        </IconButton>
                                    </span>
                                </Tooltip>
                            </Stack>
                        );
                    })}
                </Stack>

                <Box
                    sx={{ display: "flex", justifyContent: "flex-end", mt: 2 }}
                >
                    <CButtonClose onClick={handleClose} disabled={busy} />
                </Box>
            </CModal>
        </>
    );
};

export default ShareCredential;
