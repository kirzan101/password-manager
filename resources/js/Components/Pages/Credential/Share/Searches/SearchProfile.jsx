import { useEffect, useRef, useState } from "react";
import { Autocomplete, CircularProgress, TextField } from "@mui/material";
import axios from "@/Utilities/axios";

const PAGE_SIZE = 10;

const SearchProfile = ({
    credentialId,
    targetId,
    setTargetId,
    error,
    setError,
    disabled = false,
}) => {
    const [profiles, setProfiles] = useState([]);
    const [selectedProfile, setSelectedProfile] = useState(null);
    const [search, setSearch] = useState("");
    const [open, setOpen] = useState(false);
    const [page, setPage] = useState(0);
    const [hasMore, setHasMore] = useState(true);
    const [loading, setLoading] = useState(false);
    const [loadError, setLoadError] = useState("");
    const loadingRef = useRef(false);
    const requestIdRef = useRef(0);

    useEffect(() => {
        const requestId = ++requestIdRef.current;
        let active = true;

        setProfiles([]);
        setPage(0);
        setHasMore(true);
        setLoadError("");
        loadingRef.current = false;
        setLoading(false);

        if (!open) {
            return () => {
                active = false;
            };
        }

        const timeout = setTimeout(async () => {
            loadingRef.current = true;
            setLoading(true);

            try {
                const response = await axios.get(
                    `/profiles/${credentialId}/available-for-sharing`,
                    {
                        params: {
                            search: search || undefined,
                            current_page: 1,
                            per_page: PAGE_SIZE,
                        },
                    },
                );
                if (!active || requestId !== requestIdRef.current) return;
                if (!Array.isArray(response.data.data)) {
                    throw new Error("Unexpected profile search response");
                }

                setProfiles(response.data.data);
                setPage(1);
                setHasMore(response.data.data.length === PAGE_SIZE);
            } catch {
                if (active && requestId === requestIdRef.current) {
                    setLoadError("Unable to load profiles.");
                }
            } finally {
                if (active && requestId === requestIdRef.current) {
                    loadingRef.current = false;
                    setLoading(false);
                }
            }
        }, 250);

        return () => {
            active = false;
            clearTimeout(timeout);
        };
    }, [open, search]);

    const loadMore = async () => {
        if (!open || loadingRef.current || !hasMore || page === 0) return;

        const requestId = requestIdRef.current;
        const nextPage = page + 1;
        loadingRef.current = true;
        setLoading(true);
        setLoadError("");

        try {
            const response = await axios.get(
                `/profiles/${credentialId}/available-for-sharing`,
                {
                    params: {
                        search: search || undefined,
                        current_page: nextPage,
                        per_page: PAGE_SIZE,
                    },
                },
            );
            if (requestId !== requestIdRef.current) return;
            if (!Array.isArray(response.data.data)) {
                throw new Error("Unexpected profile search response");
            }

            const nextProfiles = response.data.data;
            setProfiles((currentProfiles) => {
                const profilesById = new Map(
                    currentProfiles.map((profile) => [profile.id, profile]),
                );
                nextProfiles.forEach((profile) =>
                    profilesById.set(profile.id, profile),
                );
                return Array.from(profilesById.values());
            });
            setPage(nextPage);
            setHasMore(nextProfiles.length === PAGE_SIZE);
        } catch {
            if (requestId === requestIdRef.current) {
                setLoadError("Unable to load more profiles.");
            }
        } finally {
            if (requestId === requestIdRef.current) {
                loadingRef.current = false;
                setLoading(false);
            }
        }
    };

    const selectedOption =
        profiles.find((profile) => String(profile.id) === String(targetId)) ??
        (String(selectedProfile?.id) === String(targetId)
            ? selectedProfile
            : null);

    return (
        <Autocomplete
            fullWidth
            size="small"
            disabled={disabled}
            open={open}
            onOpen={() => setOpen(true)}
            onClose={() => setOpen(false)}
            options={profiles}
            value={selectedOption}
            loading={loading}
            getOptionLabel={(option) => option.name ?? ""}
            isOptionEqualToValue={(option, value) => option.id === value.id}
            filterOptions={(options) => options}
            onInputChange={(_, value, reason) => {
                if (reason === "input" || reason === "clear") {
                    setSearch(value);
                    setSelectedProfile(null);
                    setTargetId("");
                }
            }}
            onChange={(_, profile) => {
                setSelectedProfile(profile);
                setTargetId(profile?.id ?? "");
                setError("");
            }}
            slotProps={{
                listbox: {
                    onScroll: (event) => {
                        const listbox = event.currentTarget;
                        if (
                            listbox.scrollHeight -
                                listbox.scrollTop -
                                listbox.clientHeight <=
                            16
                        ) {
                            loadMore();
                        }
                    },
                },
            }}
            renderInput={(params) => (
                <TextField
                    {...params}
                    label="Person"
                    error={!!error || !!loadError}
                    helperText={error || loadError}
                    slotProps={{
                        ...params.slotProps,
                        input: {
                            ...params.slotProps?.input,
                            endAdornment: (
                                <>
                                    {loading && (
                                        <CircularProgress
                                            color="inherit"
                                            size={16}
                                        />
                                    )}
                                    {params.slotProps?.input?.endAdornment}
                                </>
                            ),
                        },
                    }}
                />
            )}
        />
    );
};

export default SearchProfile;
