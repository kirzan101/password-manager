import { Chip, Tooltip } from "@mui/material";
import { alpha } from "@mui/material/styles";
import AdminPanelSettingsIcon from "@mui/icons-material/AdminPanelSettings";
import ShieldOutlinedIcon from "@mui/icons-material/ShieldOutlined";
import { getAccessLevel } from "../../Share/accessLevels";
import { formatLabel } from "../../categoryDefaults";

const AccessLevelBadge = ({ accessLevel }) => {
    if (typeof accessLevel !== "string" || !accessLevel.trim()) return null;

    const level = getAccessLevel(accessLevel);
    const isAdmin = accessLevel === "admin";
    const color = level?.color ?? (isAdmin ? "error" : "default");
    const Icon = level?.icon ?? (isAdmin ? AdminPanelSettingsIcon : ShieldOutlinedIcon);

    return (
        <Tooltip title="Your access" describeChild arrow>
            <Chip
                size="small"
                color={color}
                variant="outlined"
                icon={<Icon />}
                label={level?.label ?? formatLabel(accessLevel)}
                tabIndex={0}
                sx={{
                    fontWeight: 700,
                    borderRadius: 2,
                    backgroundColor: (theme) =>
                        alpha(
                            color === "default"
                                ? theme.palette.text.secondary
                                : theme.palette[color].main,
                            0.1,
                        ),
                    "& .MuiChip-icon": { color: "inherit" },
                    "&:focus-visible": {
                        outline: "2px solid",
                        outlineColor: "primary.main",
                        outlineOffset: 2,
                    },
                }}
            />
        </Tooltip>
    );
};

export default AccessLevelBadge;
