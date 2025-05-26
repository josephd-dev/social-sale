import { usePage } from "@inertiajs/react";
import React, { useEffect, useState, useRef } from "react";
import "@mantine/core/styles.css";
import { Badge, Card, Button, TextInput } from "@mantine/core";
import echo from "../../echo";
import axios from "axios";
import { notifications } from "@mantine/notifications";
import debounce from "lodash.debounce";
import { useAppContext } from "../../AppContext";

// Helper function to perform a hard reload of the page
const forceHardReload = () => {
    // Force a full page reload - this bypasses Inertia's normal handling
    const url = new URL(window.location.href);
    url.searchParams.set("_ts", Date.now()); // Add timestamp to bust cache
    window.location.href = url.href; // Full page reload
};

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
    const [connecting, setConnecting] = useState(false);
    const [liveStreamDetected, setLiveStreamDetected] = useState(false);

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

            // Check if we're going from not live to live
            if (event.post.is_live === true && !isLive) {
                setLiveStreamDetected(true);
                setConnecting(true);

                // Show notification
                notifications.show({
                    title: "Live Stream Detected",
                    message: "Live stream detected and connecting...",
                    color: "green",
                });

                // Set timeout to hard reload the page after showing message
                setTimeout(() => {
                    // Use our helper function to force a complete page reload
                    forceHardReload();
                }, 3000);
            }

            setIsLive(event.post.is_live);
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
    }, [isLive]);

    useEffect(() => {
        console.log(currentLiveStreams);

        if (currentLiveStreams) {
            // Check if we need to show the "detected" message
            const hasShownDetected = sessionStorage.getItem(
                "live_stream_detected"
            );

            if (currentLiveStreams?.is_live && !hasShownDetected) {
                setLiveStreamDetected(true);
                setConnecting(true);

                // Store in session storage that we've shown the detection message
                sessionStorage.setItem("live_stream_detected", "true");

                // Show notification
                notifications.show({
                    title: "Live Stream Detected",
                    message: "Live stream detected and connecting...",
                    color: "green",
                });

                // Delay setting isLive to true until after showing the connecting message
                setTimeout(() => {
                    // For initial page load, just transition without reload
                    setIsLive(currentLiveStreams?.is_live);
                    setConnecting(false);
                    setComments(currentLiveStreams?.comments);
                }, 3000);
            } else {
                setIsLive(currentLiveStreams?.is_live);
                setComments(currentLiveStreams?.comments);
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

    // Handle sessionStorage and page reload state
    useEffect(() => {
        // When the page loads fresh, check URL parameters
        const urlParams = new URLSearchParams(window.location.search);
        const isReloaded = urlParams.get("t");

        // If this is a reload and we're now seeing the live stream, clear the connecting flag
        if (isReloaded && currentLiveStreams?.is_live) {
            setConnecting(false);
            setIsLive(true);
        }

        // If stream becomes not live, clear the session storage
        if (!isLive && sessionStorage.getItem("live_stream_detected")) {
            sessionStorage.removeItem("live_stream_detected");
        }

        return () => {
            // Cleanup on unmount
            if (!isLive) {
                sessionStorage.removeItem("live_stream_detected");
            }
        };
    }, [isLive, currentLiveStreams]);

    return (
        <>
            {connecting ? (
                <div
                    className="flex flex-col items-center justify-center"
                    style={{ height: "80vh" }}
                >
                    <div className="text-2xl font-bold text-green-600 mb-4">
                        Live Stream Detected
                    </div>
                    <div className="text-xl text-gray-700">
                        Connecting to live stream...
                    </div>
                </div>
            ) : isLive ? (
                <div
                    id="live-stream-container"
                    className="py-12 px-2 md:px-5 flex w-full justify-center items-center"
                >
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
                            {comments.map((comment) => (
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
                        <form
                            onSubmit={handleAddComment}
                            className="flex items-center"
                        >
                            <TextInput
                                value={newComment}
                                onChange={(e) => setNewComment(e.target.value)}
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
                    </Card>
                </div>
            ) : (
                <div
                    className="text-center text-xl font-bold flex justify-center items-center italic"
                    style={{ height: "80vh", textDecoration: "italic" }}
                >
                    No Live Stream Found
                </div>
            )}
        </>
    );
};

export default Show;
