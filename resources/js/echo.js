import Echo from "laravel-echo";
import Pusher from "pusher-js";

window.Pusher = Pusher;

const echo = new Echo({
    broadcaster: "pusher",
    key: "14f69baa71df50d21aaa",
    secret: "f8f150941659c6041112",
    app_id: "1846421",
    cluster: "ap2",
    forceTLS: true,
    encrypted: true,
});

export default echo;
