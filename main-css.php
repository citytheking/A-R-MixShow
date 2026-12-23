<style>
    @import url('https://fonts.googleapis.com/css2?family=Audiowide&family=Handjet:wght,ELSH@100..900,2&family=Orbitron:wght@400..900&family=Pliant:ital,wght@0,100..900;1,100..900&family=Press+Start+2P&family=Rye&display=swap');
    *{
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }
    p{
        color: #333;
    }
    h1, h2{
        color:#333;
    }
    h1{
        font-family: "Rye", sans-serif;
    }
    .edit-section h2{
        color:#333;
    }
    .edit-section textarea{
        width: 100%;
    }
    .edit-section input[type="text"]{
        width:100%;
    }
    .edit-section input[type="email"]{
        width:100%;
    }
    .edit-section input[type="password"]{
        width:100%;
    }
    body {
        font-family: "Pliant", sans-serif;
        line-height: 1.6;
    }
    #homepage-body {
        text-align: center;
        background-size: cover;
        background-position: center;
    }
    .black-text{
        color:black;
    }
    .edit-section {
        color: #333;
        text-align: center;
        background: #f5f5f5;
        padding: 2rem;
        margin: 2em;
        border-radius: 5px;
        display: flex;
        flex-direction: column; /* Stacks inputs vertically */
        align-items: center;    /* Centers horizontally */
        justify-content: center; /* Centers vertically if container has height */
    }
    button {
        padding: 12px 30px;
        background: rgb(243, 32, 49);
        color: white;
        border: none;
        font-weight: bold;
        cursor: pointer;
        font-size: 1rem;
        transition: all 0.3s ease;
    }

    button:hover {
        transform: scale(1.1);
    }
    /* Modal styles */
    .modal {
        position: fixed;
        top: 5em;
        left: 5%;
        width: 90%;
        background: rgba(0, 0, 0, 0.8);
        display: flex;
        justify-content: center;
        align-items: center;
        z-index: 1100;
        padding: 1em;
        padding-bottom: 2em;
        overflow-y: auto;
        color: #fff;
    }
    .modal-content{
        
    }
    .modal-overlay {
      position: fixed;
      inset: 0; /* Anchors to top, right, bottom, and left edges */
      background-color: rgba(15, 23, 42, 0.75);
      backdrop-filter: blur(4px); /* Optional frosted glass effect */
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 1rem; /* Prevents modal from touching screen edges on mobile */
      z-index: 1050; /* Ensures it sits below the modal */
    }
    .close-button {
        position: fixed;
        top: 3.5em;
        left: 6%;
        font-size: 1.5rem;
        cursor: pointer;
        color: rgb(243, 32, 49);
        background: #fff;
        padding:.2em;
        border-radius: 50%;
        display: inline-flex;
        justify-content: center;
        align-items: center;
        width: 1em;
        height: 1em;
    }
    /* Responsive styles */
@media only screen and (max-width: 768px) {
    .edit-section{
        padding: .5rem;
        width:100%;
        margin: 0;
    }
    #header-banner {
        padding: 1em 0.1em;
    }
    #site-title {
        font-size: .6rem;
    }
    .header-logo{
        width: 15%;
    }
    a#call-in-button {
        margin: 0 .1em;
        padding: 0.3rem 0.5rem;
        font-size: 0.8rem;
    }
}
</style>
