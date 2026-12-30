import Grid from "@mui/material/Grid";

const CFormRow = ({ children, spacing = 2, sx, ...props }) => {
    return (
        <Grid container spacing={spacing} sx={{ py: 1, ...sx }} {...props}>
            {children}
        </Grid>
    );
};

export default CFormRow;
