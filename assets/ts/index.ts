import {InitObject} from "./types/types.ts";
import icons from './icons/index.ts'
import buttonSpinner from './buttonSpinner/index.ts'

const elements: InitObject[] = [icons, buttonSpinner]

const init = () => {
    elements.forEach((element) => {
            element.init()
        }
    )
}
init()
