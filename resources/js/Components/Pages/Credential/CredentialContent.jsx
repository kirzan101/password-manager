import { useEffect, useState, useCallback } from "react";
import { Typography, Grid, ToggleButton, ToggleButtonGroup } from "@mui/material";
import { CBoxContent, CSearchField } from "@/Components";

import AlertTransaction from "@/Components/Utilities/AlertTransaction";
import CardList from "./Components/CardList";
import AddCredential from "./Actions/AddCredential";

const CredentialContent = ({ flash, errors, can, categories, environments }) => {
    const [search, setSearch] = useState("");
    const [debouncedSearch, setDebouncedSearch] = useState("");
    const [refreshKey, setRefreshKey] = useState(0);
    const [listing, setListing] = useState("individual");

    const refreshTable = useCallback(() => {
        setRefreshKey((key) => key + 1);
    }, []);

    useEffect(() => {
        const timer = setTimeout(() => {
            setDebouncedSearch(search);
        }, 500); // 500ms delay

        return () => clearTimeout(timer);
    }, [search]);

    return (
        <CBoxContent>
            <Grid
                container
                spacing={2}
                sx={{ mb: 2, display: "flex", alignItems: "center" }}
            >
                {/* Left: Title + Button */}
                <Grid
                    size={{ xs: 12, md: 6 }}
                    sx={{
                        display: "flex",
                        alignItems: "center",
                        flexWrap: "wrap",
                        gap: 2,
                    }}
                >
                    <Typography variant="h4">Credentials</Typography>

                    <AddCredential
                        sx={{
                            display: "inline-flex",
                            ml: { xs: "auto", md: 0 },
                        }}
                        flash={flash}
                        errors={errors}
                        can={can}
                        onSuccess={refreshTable}
                        categories={categories}
                        environments={environments}
                    />
                    <ToggleButtonGroup
                        exclusive
                        size="small"
                        value={listing}
                        onChange={(_, value) => value && setListing(value)}
                        aria-label="Credential listing"
                        sx={{
                            width: { xs: "100%", sm: "auto" },
                            "& .MuiToggleButton-root": {
                                flex: { xs: 1, sm: "initial" },
                            },
                        }}
                    >
                        <ToggleButton value="individual">Individual</ToggleButton>
                        <ToggleButton value="group">Group</ToggleButton>
                    </ToggleButtonGroup>
                </Grid>

                {/* Right: Search */}
                <Grid
                    size={{ xs: 12, md: 6 }}
                    display="flex"
                    sx={{
                        justifyContent: {
                            xs: "flex-start",
                            md: "flex-end",
                        },
                    }}
                >
                    <CSearchField
                        sx={{
                            width: {
                                xs: "100%",
                            },
                        }}
                        label="Search Credentials"
                        placeholder="Type to search credentials..."
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                    />
                </Grid>
            </Grid>

            {/* Display flash messages if they exist */}
            {flash?.error && <AlertTransaction flash={flash} />}

            <CardList
                key={`${refreshKey}-${listing}`}
                flash={flash}
                can={can}
                errors={errors}
                listing={listing}
                environments={environments}
                queryParams={debouncedSearch ? { search: debouncedSearch } : {}}
            />
        </CBoxContent>
    );
};

export default CredentialContent;
