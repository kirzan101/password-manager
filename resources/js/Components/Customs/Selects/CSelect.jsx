import { MenuItem } from "@mui/material";
import CTextField from "../TextFields/CTextField";

const CSelect = ({
    options,
    value,
    onChange,
    label,
    error,
    helperText,
    isReadonly = false,
    tabIndex,
    slotProps = {},
    required = false,
}) => {
    return (
        <CTextField
            select
            fullWidth
            label={label}
            value={value}
            onChange={onChange}
            error={!!error}
            helperText={helperText ?? error}
            isReadonly={isReadonly}
            tabIndex={tabIndex}
            required={required}
            slotProps={slotProps}
        >
            {options.map((option) => (
                <MenuItem key={option.value} value={option.value}>
                    {option.label}
                </MenuItem>
            ))}
        </CTextField>
    );
};

export default CSelect;
