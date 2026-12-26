const init = () => {
    const buttons = document.querySelectorAll("[data-button-spinner]")

    buttons.forEach((button) =>
        button.closest("form")?.addEventListener("submit", () => {

            button.setAttribute("disabled", "disabled")
            button.querySelector("[data-spinner]")?.classList.remove("hidden")
        })
    )
}

export default {init}

