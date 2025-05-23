import { usePage } from "@inertiajs/react";
import React, { useEffect, useState, useRef } from "react";
import "@mantine/core/styles.css";
import { Badge, Card, Button, TextInput, Loader, Alert } from "@mantine/core";
import echo from "../../echo";
import axios from "axios";
import { notifications } from "@mantine/notifications";
import debounce from "lodash.debounce";
import { useAppContext } from "../../AppContext";

const Show = () => {
    const { message, commentSubmitBtnRef } = useAppContext();
    const [comments, setComments] = useState([]);
    const [newComment, setNewComment] = useState("");
    const [sendMessageLoading, setSendMessageLoading] = useState(false);
    const [hasMore, setHasMore] = useState(true);
    const commentsEndRef = useRef(null);
    const { props } = usePage();
    const currentLiveStreams = props.current_live_streams;
    const [isLive, setIsLive] = useState(false);

    // Connection status states
    const [echoConnected, setEchoConnected] = useState(false);
    const [livestreamDetected, setLivestreamDetected] = useState(false);
    const [showConnectionMessages, setShowConnectionMessages] = useState(true);
    const [isInitialLoading, setIsInitialLoading] = useState(true);
    const [reloaded, setReloaded] = useState(false);
    const [commentsReady, setCommentsReady] = useState(false);
    const [needsHardReload, setNeedsHardReload] = useState(false);
    const [reloadComplete, setReloadComplete] = useState(false);
    const [reloadAttempted, setReloadAttempted] = useState(false);
    const hasTriggeredReload = useRef(false); // Setup hard reload mechanism

    // Use ref to persist reload state across renders
    const reloadStateRef = useRef({
        hasDetectedLivestream: false,
        hasConnectedEcho: false,
        hasAttemptedReload: false,
        hasCompletedReload: false,
    });
    useEffect(() => {
        // Use this to check if we should consider a reload
        const shouldConsiderReload =
            livestreamDetected &&
            echoConnected &&
            !reloadStateRef.current.hasAttemptedReload;

        console.log("Reload status check:", {
            reloadComplete,
            reloadAttempted,
            livestreamDetected,
            echoConnected,
            hasTriggeredReload: hasTriggeredReload.current,
            reloadStateRef: { ...reloadStateRef.current },
            shouldConsiderReload,
        });

        // Track livestream and echo connection in ref
        if (
            livestreamDetected &&
            !reloadStateRef.current.hasDetectedLivestream
        ) {
            reloadStateRef.current.hasDetectedLivestream = true;
        }

        if (echoConnected && !reloadStateRef.current.hasConnectedEcho) {
            reloadStateRef.current.hasConnectedEcho = true;
        }

        // Check for reload completion first
        if (needsHardReload && !reloadComplete) {
            // Page has been reloaded and component remounted
            reloadStateRef.current.hasCompletedReload = true;
            reloadStateRef.current.hasAttemptedReload = true;
            setReloadComplete(true);
            setReloaded(true);
            console.log("Hard reload process completed");
        }
        // Only attempt reload if conditions are met and we haven't attempted before
        else if (shouldConsiderReload && !hasTriggeredReload.current) {
            // Mark that we've attempted a reload to prevent loops
            reloadStateRef.current.hasAttemptedReload = true;
            setReloadAttempted(true);
            hasTriggeredReload.current = true;

            // Set UI state for reload
            setNeedsHardReload(true);
            console.log("Setting up hard reload - one time only");

            // Schedule the hard reload after a brief delay - ONE TIME ONLY
            setTimeout(() => {
                console.log("Executing hard reload");
                window.location.reload();
            }, 1000);
        }
    }, [
        livestreamDetected,
        echoConnected,
        reloadComplete,
        reloadAttempted,
        needsHardReload,
    ]);

    // Initialize component with necessary setup
    useEffect(() => {
        console.log("Component mount check:", {
            reloadComplete,
            reloadAttempted,
            reloadStateRef: { ...reloadStateRef.current },
        });

        // Check for reload using performance API
        let wasReloaded = false;
        if (window.performance) {
            const navigationEntries =
                performance.getEntriesByType("navigation");
            if (
                navigationEntries.length > 0 &&
                navigationEntries[0].type === "reload"
            ) {
                wasReloaded = true;
                console.log("Page was reloaded (detected via Performance API)");
            }
        }

        // If we detect a reload, update our state accordingly
        if (wasReloaded) {
            setReloaded(true);
            // Ensure we don't trigger another reload
            reloadStateRef.current.hasAttemptedReload = true;
        }

        // Reset the loading state after 3 seconds
        const timer = setTimeout(() => {
            setIsInitialLoading(false);

            // Set comments ready with a small additional delay
            setTimeout(() => {
                setCommentsReady(true);
            }, 300);
        }, 3000);

        // Return cleanup function
        return () => clearTimeout(timer);
    }, []);

    // Handle Echo connection status
    useEffect(() => {
        const checkEchoConnection = () => {
            const isConnected =
                echo.connector.pusher.connection.state === "connected";
            setEchoConnected(isConnected);

            if (isConnected) {
                console.log("Echo connection established");
                notifications.show({
                    title: "Connection Status",
                    message: "Echo connection established",
                    color: "green",
                });

                // Hide connection messages after 3 seconds
                setTimeout(() => {
                    setShowConnectionMessages(false);
                }, 3000);

                // Re-check if there's already a livestream when connection is established
                if (
                    currentLiveStreams?.is_live &&
                    !livestreamDetected &&
                    !reloadStateRef.current.hasAttemptedReload
                ) {
                    console.log(
                        "Connection established and found existing livestream"
                    );
                    setLivestreamDetected(true);
                }
            }
        };

        // Check connection on component mount
        checkEchoConnection();

        // Listen for connection status changes
        echo.connector.pusher.connection.bind("connected", () => {
            setEchoConnected(true);
            console.log("Echo connection established via event");

            // Re-check livestream status when connection is established
            if (
                currentLiveStreams?.is_live &&
                !livestreamDetected &&
                !reloadStateRef.current.hasAttemptedReload
            ) {
                console.log("Connection event - found existing livestream");
                setLivestreamDetected(true);
            }

            // Hide connection messages after 3 seconds
            setTimeout(() => {
                setShowConnectionMessages(false);
            }, 3000);
        });

        echo.connector.pusher.connection.bind("disconnected", () => {
            setEchoConnected(false);
            setShowConnectionMessages(true);
            console.log("Echo connection lost");
        });

        return () => {
            echo.connector.pusher.connection.unbind("connected");
            echo.connector.pusher.connection.unbind("disconnected");
        };
    }, [currentLiveStreams, livestreamDetected, reloadStateRef]);

    useEffect(() => {
        const fetchComments = async () => {
            try {
                const res = await axios.get(`/latest-comments`);
                if (res.data && res.data.data && res.data.data.comments) {
                    const fetchedComments = res.data.data.comments;
                    setComments(fetchedComments);
                }
            } catch (error) {
                console.log("Error fetching comments:", error);
            }
        };

        if (currentLiveStreams && currentLiveStreams?.is_live) {
            fetchComments();
            const interval = setInterval(fetchComments, 5000);

            return () => clearInterval(interval);
        }
    }, [currentLiveStreams]);

    useEffect(() => {
        if (message) {
            setNewComment(message);
        }
    }, [message]);

    useEffect(() => {
        const handleCommentPosted = debounce((event) => {
            setComments((prevComments) => {
                const updatedComments = [...prevComments, event.comment];
                return updatedComments;
            });
        }, 100);

        echo.channel("my-channel").listen(
            ".comment.posted",
            handleCommentPosted
        );

        return () => {
            echo.channel("my-channel").stopListening(
                ".comment.posted",
                handleCommentPosted
            );
        };
    }, []);

    useEffect(() => {
        const handleStreamUpdate = (event) => {
            console.log(event, "event");

            setIsLive(event.post.is_live);

            // Update livestream detection state
            if (
                event.post.is_live &&
                !reloadStateRef.current.hasAttemptedReload
            ) {
                setLivestreamDetected(true);
                notifications.show({
                    title: "Livestream Status",
                    message: "Livestream detected!",
                    color: "blue",
                });
            } else {
                setLivestreamDetected(false);
            }
        };

        echo.channel("live-stream").listen(
            ".stream.update",
            handleStreamUpdate
        );

        return () => {
            echo.channel("live-stream").stopListening(
                ".stream.update",
                handleStreamUpdate
            );
        };
    }, []);

    useEffect(() => {
        console.log(currentLiveStreams);

        if (currentLiveStreams) {
            setIsLive(currentLiveStreams?.is_live);
            setComments(currentLiveStreams?.comments);

            if (
                currentLiveStreams?.is_live &&
                !reloadStateRef.current.hasAttemptedReload
            ) {
                setLivestreamDetected(true);
                notifications.show({
                    title: "Livestream Status",
                    message: "Livestream detected on page load!",
                    color: "blue",
                });
            }
        }
    }, []);

    useEffect(() => {
        if (
            commentsEndRef.current &&
            commentsEndRef.current.getBoundingClientRect().top <
                window.innerHeight
        ) {
            commentsEndRef.current.scrollIntoView({
                behavior: "smooth",
                block: "nearest",
                inline: "start",
            });
        }
    }, [comments]);

    const handleAddComment = async (e) => {
        e.preventDefault();
        setSendMessageLoading(true);
        try {
            const res = await axios.post(
                `/post-comment/${currentLiveStreams?.id}`,
                {
                    message: newComment,
                }
            );
            if (!res.data.error) {
                setNewComment("");
            } else {
                notifications.show({
                    title: "Error",
                    message: res.data.message,
                    color: "red",
                });
            }
        } catch (error) {
            console.log(error);
            notifications.show({
                title: "Error",
                message: "An error occurred while posting the comment.",
                color: "red",
            });
        } finally {
            setSendMessageLoading(false);
        }
    };

    // const loadMoreComments = async () => {
    //     // Future implementation for loading more comments if necessary
    // };

    // const handleScroll = (e) => {
    //     if (e.target.scrollTop === 0 && hasMore) {
    //         loadMoreComments();
    //     }
    // };

    // Cleanup when component is unmounted
    useEffect(() => {
        return () => {
            // Cleanup function to run when component unmounts
            console.log("Cleaning up component resources");

            // For unmounting that's not a reload, there's nothing specific to clean up
            // since we're no longer using sessionStorage
            if (!needsHardReload) {
                console.log("Full cleanup - component permanently unmounting");
            } else {
                console.log(
                    "Partial cleanup - component unmounting for page refresh"
                );
            }
        };
    }, [needsHardReload]);

    return (
        <>
            {needsHardReload || isInitialLoading ? (
                <div className="py-40 px-2 md:px-5 flex w-full justify-center items-center">
                    <div className="flex flex-col items-center justify-center p-4 ">
                        <Loader size="xl" color="dark" className="mb-6" />
                        <div className="text-lg font-semibold text-black mb-4 text-center">
                            Livestream detected and connecting...
                        </div>
                    </div>
                </div>
            ) : (
                <div className="py-12 px-2 md:px-5 flex w-full justify-center items-center">
                    <Card
                        withBorder
                        shadow="sm"
                        radius="md"
                        maw={600}
                        className="w-full"
                    >
                        <Card.Section withBorder py="md" px="lg" mb={16}>
                            <div className="flex justify-between items-center">
                                <div className="flex flex-row items-center gap-4">
                                    <h2 className="text-xl font-bold">
                                        Live Stream
                                    </h2>{" "}
                                    <Badge color="green">Live</Badge>
                                </div>
                            </div>
                        </Card.Section>
                        <div
                            // onScroll={handleScroll}
                            className="flex-1 justify-end overflow-y-auto mb-4 space-y-2"
                            style={{ minHeight: "400px", maxHeight: "500px" }}
                        >
                            {/* Comments list - only show when comments are ready */}
                            {commentsReady &&
                                comments.map((comment) => (
                                    <div
                                        key={comment.id}
                                        className="p-2 border rounded bg-gray-100 flex justify-between items-end"
                                    >
                                        <div>
                                            <div className="text-sm font-bold">
                                                {comment.commenter}
                                            </div>
                                            <div className="text-sm">
                                                {comment.message}
                                            </div>
                                        </div>
                                        <div className="text-xs text-gray-500">
                                            {new Date(
                                                comment.facebook_created_at
                                            ).toLocaleString()}
                                        </div>
                                    </div>
                                ))}
                            <div ref={commentsEndRef} />
                        </div>
                        {commentsReady && (
                            <form
                                onSubmit={handleAddComment}
                                className="flex items-center"
                            >
                                <TextInput
                                    value={newComment}
                                    onChange={(e) =>
                                        setNewComment(e.target.value)
                                    }
                                    placeholder="Type a comment..."
                                    className="flex-1 mr-2"
                                    size="sm"
                                />
                                <Button
                                    type="submit"
                                    size="sm"
                                    ref={commentSubmitBtnRef}
                                    loading={sendMessageLoading}
                                >
                                    Send
                                </Button>
                            </form>
                        )}
                    </Card>
                </div>
            )}
        </>
    );
};

export default Show;
