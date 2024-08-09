import { usePage } from "@inertiajs/react";
import React, { useEffect, useState, useRef } from "react";
import "@mantine/core/styles.css";
import {
    Anchor,
    Badge,
    Card,
    Group,
    Table,
    Text,
    Collapse,
    Button,
    Drawer,
    TextInput,
} from "@mantine/core";
import echo from "../../echo";
import axios from "axios";

const Show = () => {
    const [comments, setComments] = useState([]);
    const [newComment, setNewComment] = useState("");
    const [isFetching, setIsFetching] = useState(false);
    const [hasMore, setHasMore] = useState(true);
    const [searchQuery, setSearchQuery] = useState("");
    const commentsEndRef = useRef(null);
    const { props } = usePage();
    const currentLiveStreams = props.current_live_streams;
    console.log(currentLiveStreams);
    

        useEffect(() => {
            // const liveStream = currentLiveStreams.find(
            //     (stream) => stream.is_live === 1
            // );
            // console.log(
            //     "🚀 ~ intervalId ~ liveStream:",
            //     `live-comments${liveStream.facebook_id}`
            // );

            // if (liveStream) {
            echo.channel(`my-channel`).listen(".comment.posted", (event) => {
                console.log("Event received:", event);
                // setComments((prevComments) => [
                //     ...prevComments,
                //     event.comment,
                // ]);
            });
        }, [currentLiveStreams]);

    useEffect(() => {
        const liveStream = currentLiveStreams
        if (liveStream) {
            setComments(liveStream.comments);
        }
    }, []);

    // useEffect(() => {
    //     if (comments.length > 0) {
    //         commentsEndRef.current.scrollIntoView({ behavior: "auto" });
    //     }
    // }, [comments]);

    const loadMoreComments = async () => {
        // if (isFetching || !hasMore) return;
        // setIsFetching(true);

        // const olderComments = Array.from({ length: 5 }, (_, i) => ({
        //     id: comments.length + i,
        //     commenter: "Tribler Hudson",
        //     message: `This is an older comment ${comments.length + i}`,
        //     created_at: new Date(
        //         new Date().setSeconds(
        //             new Date().getSeconds() - (comments.length + i + 10)
        //         )
        //     ).toISOString(),
        // }));

        // if (olderComments.length === 0) {
        //     setHasMore(false);
        // } else {
        //     setComments((prevComments) => [...olderComments, ...prevComments]);
        // }
        // setIsFetching(false);
    };

    const handleScroll = (e) => {
        // const { scrollTop, scrollHeight, clientHeight } = e.currentTarget;
        // if (scrollHeight - scrollTop === clientHeight) {
        //     loadMoreComments();
        // }
    };

    const handleAddComment = async() => {
        // if (newComment.trim()) {
        //     setComments((prevComments) => [
        //         ...prevComments,
        //         {
        //             id: comments.length,
        //             commenter: "You",
        //             message: newComment,
        //             created_at: new Date().toISOString(),
        //         },
        //     ]);
        //     setNewComment("");
        //     commentsEndRef.current.scrollIntoView({ behavior: "smooth" });
        // }

        try {
            const res = await axios.post(`/post-comment/${currentLiveStreams?.id}`, {
                message: newComment,
            });
            console.log(res);
            

        } catch (error) {
            console.log(error);
            
        }
    };

    // useEffect(() => {
    //     // const intervalId = setInterval(() => {
    //         setComments((prevComments) => [
    //             ...prevComments,
    //             {
    //                 id: prevComments.length + 1,
    //                 commenter: `Live User ${prevComments.length + 1}`,
    //                 message: `This is a live comment number ${
    //                     prevComments.length + 1
    //                 }`,
    //                 created_at: new Date().toISOString(),
    //             },
    //         ]);
    //         commentsEndRef.current.scrollIntoView({ behavior: "smooth" });
    //     // }, 5000);

    //     return () => clearInterval(intervalId);
    // }, []);

    const filteredComments = comments.filter(
        (comment) =>
            comment.commenter
                .toLowerCase()
                .includes(searchQuery.toLowerCase()) ||
            comment.message.toLowerCase().includes(searchQuery.toLowerCase())
    );

    

    return (
        <div className="py-12 flex w-full justify-center items-center">
            <Card
                withBorder
                shadow="sm"
                radius="md"
                maw={600}
                className="w-full"
            >
                <Card.Section withBorder py="md" px="lg" mb={16}>
                    <div className="flex justify-between items-center">
                        <div className="flex items-center gap-4">
                            <h2 className="text-xl font-bold">Live Stream</h2>{" "}
                            <Badge color="green">Live</Badge>
                        </div>
                        <TextInput
                            value={searchQuery}
                            onChange={(e) => setSearchQuery(e.target.value)}
                            placeholder="Search comments..."
                            className="w-[90%]"
                            size="sm"
                        />
                    </div>
                </Card.Section>
                <div
                    onScroll={handleScroll}
                    className="flex-1 overflow-y-auto mb-4 space-y-2"
                    style={{ maxHeight: "400px" }}
                >
                    {filteredComments.map((comment) => (
                        <div
                            key={comment.id}
                            className="p-2 border rounded bg-gray-100"
                        >
                            <div className="text-sm font-bold">
                                {comment.commenter}
                            </div>
                            <div className="text-sm">{comment.message}</div>
                            <div className="text-xs text-gray-500">
                                {new Date(comment.created_at).toLocaleString()}
                            </div>
                        </div>
                    ))}
                    <div ref={commentsEndRef} />
                </div>
                <div className="flex items-center">
                    <TextInput
                        value={newComment}
                        onChange={(e) => setNewComment(e.target.value)}
                        placeholder="Type a comment..."
                        className="flex-1 mr-2"
                        size="sm"
                    />
                    <Button onClick={handleAddComment} size="sm">
                        Send
                    </Button>
                </div>
            </Card>
        </div>
    );
};

export default Show;
