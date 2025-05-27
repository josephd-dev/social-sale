import { usePage } from "@inertiajs/react";
import React, { useEffect, useState, useRef } from "react";
import "@mantine/core/styles.css";
import { Badge, Card, Button, TextInput } from "@mantine/core";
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
    const [livestreamDetected, setLivestreamDetected] = useState(() => {
        // Check if we've already detected a livestream in this session
        return localStorage.getItem("livestreamDetected") === "true";
    });
    const [showBanner, setShowBanner] = useState(false);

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
            const newIsLiveState = event.post.is_live;
            setIsLive(newIsLiveState);

            // If the livestream ends, reset the detection state
            if (!newIsLiveState) {
                localStorage.removeItem("livestreamDetected");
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
        if (currentLiveStreams) {
            const newIsLiveState = currentLiveStreams?.is_live;
            setIsLive(newIsLiveState);
            setComments(currentLiveStreams?.comments);

            // If the livestream ends, reset the detection state
            if (!newIsLiveState) {
                localStorage.removeItem("livestreamDetected");
                setLivestreamDetected(false);
            }
        }
    }, []);

    // Effect for handling livestream detection and page reload

    // Effect for handling livestream detection notification and page reload
    useEffect(() => {
        if (isLive && !livestreamDetected) {
            // Set the state and save to localStorage to persist across reloads
            setLivestreamDetected(true);
            localStorage.setItem("livestreamDetected", "true");

            // Show the banner
            setShowBanner(true);

            // Force a hard reload after 1 second
            setTimeout(() => {
                const cacheBuster = Date.now();
                const url = new URL(window.location.href);

                window.location.href = url.toString(); // Triggers full reload with cache-busting
            }, 2000); // 1 second delay
        }
    }, [isLive, livestreamDetected]);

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

    // We no longer need a separate effect for the banner
    // as we're handling everything in the main effect

    return (
        <>
            {showBanner ? (
                <div className="flex flex-col items-center justify-center h-screen">
                    <div className="px-4 py-3 rounded mb-4 max-w-md w-full">
                        <div className="flex flex-col items-center mb-3">
                            <div className="animate-spin rounded-full h-12 w-12 border-b-2 border-black mb-3"></div>
                        </div>

                        <div className="text-center mt-2 ">
                            Live stream detected and connecting...
                        </div>
                    </div>
                </div>
            ) : isLive && livestreamDetected ? (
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
