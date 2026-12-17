const mongoose = require('mongoose')
mongoose.connect('mongodb://127.0.0.1:27017/webnhom4');

const userSchema = new mongoose.Schema({
  name: String,
  age: Number
})
const user = mongoose.model('user', userSchema)

const findUser = async () => {
  try {
    const userFind = await user.find();
    console.log("Find user:" + userFind);
  } catch (err) {
    console.log(err);
  }
  mongoose.disconnect();
}
findUser();
