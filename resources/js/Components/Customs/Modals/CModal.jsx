import { Modal, Box, Typography, Fade } from "@mui/material";
import { iconMap } from "../../../Utilities/icons";

const CModal = ({
    title,
    titleIcon,
    description,
    width = 400,
    children,
    open,
    onClose,
    ...props
}) => {
    const modalStyle = {
        position: "absolute",
        top: "50%",
        left: "50%",
        transform: "translate(-50%, -50%)",

        width: {
            xs: "90%", // mobile
            sm: width, // tablet and up
        },

        maxWidth: 1000,

        bgcolor: "background.paper",
        borderRadius: 2,
        boxShadow: 24,
        px: 4,
        py: 2,
        maxHeight: "calc(100vh - 32px)",
        display: "flex",
        flexDirection: "column",
        overflow: "hidden",
    };

    // use the titleIcon prop to get the corresponding icon component from the iconMap
    // uppercase the first letter of the titleIcon prop to match the key in the iconMap
    const TitleIcon = titleIcon ? iconMap?.[titleIcon] : null;

    return (
        <Modal
            open={open}
            onClose={onClose}
            aria-labelledby="cmodal-title"
            aria-describedby="cmodal-description"
            {...props}
        >
            <Fade in={open} timeout={300}>
                <Box sx={modalStyle}>
                    {(titleIcon || title) && (
                        <Box
                            sx={{
                                display: "flex",
                                alignItems: "center",
                                gap: 1,
                                mb: 2,
                                flexShrink: 0,
                            }}
                        >
                            {TitleIcon && <TitleIcon />}

                            {title && (
                                <Typography
                                    id="cmodal-title"
                                    variant="h6"
                                    component="h2"
                                    sx={{ m: 0 }}
                                >
                                    {title}
                                </Typography>
                            )}
                        </Box>
                    )}

                    {description && (
                        <Typography
                            id="cmodal-description"
                            sx={{ mt: 1, mb: 2 }}
                        >
                            {description}
                        </Typography>
                    )}

                    <Box
                        sx={{
                            minHeight: 0,
                            display: "flex",
                            flexDirection: "column",
                            flex: 1,
                            overflow: "hidden",
                        }}
                    >
                        {children}
                    </Box>
                </Box>
            </Fade>
        </Modal>
    );
};

export default CModal;
